<?php

namespace App\Services;

use App\Enums\LearningMaterialType;
use App\Enums\OnboardingStage;
use App\Enums\OrderStatus;
use App\Models\Enrollment;
use App\Models\LearningMaterial;
use App\Models\Order;
use App\Models\ScreeningResponse;
use App\Models\User;
use App\Models\WorkshopGroup;
use App\Models\WorkshopSession;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Support\Facades\DB;

class EnrollmentStateService
{
    /**
     * Provision a Stage 1 enrollment from a paid or verified order.
     */
    public function provisionFromOrder(Order $order, ?string $gatewayTransactionId = null): Enrollment
    {
        return DB::transaction(function () use ($order, $gatewayTransactionId): Enrollment {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()
                ->with(['workshop', 'variant'])
                ->lockForUpdate()
                ->findOrFail($order->id);

            if ($lockedOrder->status !== OrderStatus::Paid) {
                $lockedOrder->update([
                    'status' => OrderStatus::Paid,
                    'paid_at' => $lockedOrder->paid_at ?? now(),
                    'gateway_transaction_id' => $gatewayTransactionId ?? $lockedOrder->gateway_transaction_id,
                ]);
            }

            $existing = Enrollment::query()
                ->where('order_id', $lockedOrder->id)
                ->orWhere(function ($query) use ($lockedOrder): void {
                    $query->where('user_id', $lockedOrder->user_id)
                        ->where('workshop_id', $lockedOrder->workshop_id);
                })
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $lockedOrder->loadMissing(['workshop', 'variant']);
            $workshop = $lockedOrder->workshop;
            $isRecordedSeminar = $workshop?->isRecordedSeminar() ?? false;

            if ($isRecordedSeminar) {
                $accessDays = max(1, (int) ($lockedOrder->variant?->access_days ?? $workshop?->recording_access_days ?? 90));

                return Enrollment::query()->create([
                    'user_id' => $lockedOrder->user_id,
                    'child_name' => $lockedOrder->child_name,
                    'child_age' => $lockedOrder->child_age,
                    'workshop_id' => $lockedOrder->workshop_id,
                    'workshop_variant_id' => $lockedOrder->workshop_variant_id,
                    'order_id' => $lockedOrder->id,
                    'onboarding_stage' => OnboardingStage::GroupAssigned,
                    'workshop_group_id' => null,
                    'group_assigned_at' => now(),
                    'recording_expires_at' => now()->addDays($accessDays),
                ]);
            }

            return Enrollment::query()->create([
                'user_id' => $lockedOrder->user_id,
                'child_name' => $lockedOrder->child_name,
                'child_age' => $lockedOrder->child_age,
                'workshop_id' => $lockedOrder->workshop_id,
                'workshop_variant_id' => $lockedOrder->workshop_variant_id,
                'order_id' => $lockedOrder->id,
                'onboarding_stage' => OnboardingStage::RegisteredPendingForm,
            ]);
        });
    }

    /**
     * Transition an enrollment from Stage 1 to Stage 2 upon screening submission.
     *
     * @param  array<int, array{question_id: int, value: string}>  $answers
     */
    public function submitScreening(Enrollment $enrollment, array $answers): ScreeningResponse
    {
        return DB::transaction(function () use ($enrollment, $answers): ScreeningResponse {
            /** @var Enrollment $locked */
            $locked = Enrollment::query()
                ->lockForUpdate()
                ->findOrFail($enrollment->id);

            if (! $locked->isRegisteredPendingForm()) {
                throw new DomainException('Screening form can only be submitted while in Stage 1.');
            }

            $response = ScreeningResponse::query()->updateOrCreate(
                ['enrollment_id' => $locked->id],
                ['answers' => array_values($answers)],
            );

            $locked->update([
                'onboarding_stage' => OnboardingStage::UnderReview,
                'screening_submitted_at' => now(),
            ]);

            return $response;
        });
    }

    /**
     * Transition an enrollment from Stage 2 to Stage 3 and assign a cohort group.
     */
    public function assignGroup(
        Enrollment $enrollment,
        WorkshopGroup $group,
        User $reviewer,
        ?string $adminNotes = null,
        ?int $recordingAccessDays = null,
    ): Enrollment {
        return DB::transaction(function () use ($enrollment, $group, $reviewer, $adminNotes, $recordingAccessDays): Enrollment {
            /** @var Enrollment $locked */
            $locked = Enrollment::query()
                ->with(['workshop', 'variant', 'screeningResponse'])
                ->lockForUpdate()
                ->findOrFail($enrollment->id);

            if ($locked->isRegisteredPendingForm()) {
                throw new DomainException('Cannot assign a group before the screening form is submitted.');
            }

            if ($group->workshop_id !== $locked->workshop_id) {
                throw new DomainException('Selected group does not belong to the enrolled workshop.');
            }

            /** @var WorkshopGroup $lockedGroup */
            $lockedGroup = WorkshopGroup::query()
                ->lockForUpdate()
                ->findOrFail($group->id);

            if ($locked->workshop_group_id !== $lockedGroup->id && $lockedGroup->remainingSlots() <= 0) {
                throw new DomainException('Selected group has reached its maximum capacity.');
            }

            $now = now();
            $days = $recordingAccessDays ?? $locked->variant?->access_days ?? $locked->workshop->recording_access_days;

            $locked->update([
                'workshop_group_id' => $lockedGroup->id,
                'onboarding_stage' => OnboardingStage::GroupAssigned,
                'group_assigned_at' => $locked->group_assigned_at ?? $now,
                'recording_expires_at' => $now->copy()->addDays($days),
            ]);

            if ($locked->screeningResponse !== null) {
                $locked->screeningResponse->update([
                    'admin_notes' => $adminNotes ?? $locked->screeningResponse->admin_notes,
                    'reviewed_by' => $reviewer->id,
                    'reviewed_at' => $now,
                ]);
            }

            return $locked->fresh(['group', 'screeningResponse']) ?? $locked;
        });
    }

    /**
     * Determine whether an enrollment can join a live workshop session right now.
     */
    public function canJoinSession(Enrollment $enrollment, WorkshopSession $session, ?CarbonInterface $at = null): bool
    {
        if (! $enrollment->isGroupAssigned()) {
            return false;
        }

        if ($enrollment->workshop_id !== $session->workshop_id) {
            return false;
        }

        if ($session->workshop_group_id !== null && $session->workshop_group_id !== $enrollment->workshop_group_id) {
            return false;
        }

        return $session->isJoinWindowOpen($at);
    }

    /**
     * Determine whether an enrollment can access a learning material.
     *
     * Handouts and resource links remain accessible permanently; recordings expire after recording_expires_at.
     */
    public function canAccessMaterial(Enrollment $enrollment, LearningMaterial $material, ?CarbonInterface $at = null): bool
    {
        if (! $enrollment->isGroupAssigned() || ! $material->is_published) {
            return false;
        }

        if ($enrollment->workshop_id !== $material->workshop_id) {
            return false;
        }

        if (! $enrollment->workshop->isRecordedSeminar() && ! $material->isVisibleToGroup($enrollment->workshop_group_id)) {
            return false;
        }

        if ($material->type === LearningMaterialType::Recording) {
            return $enrollment->recordingAccessIsActive($at);
        }

        return true;
    }

    /**
     * Determine whether an enrollment can access a session's published recording.
     */
    public function canAccessSessionRecording(Enrollment $enrollment, WorkshopSession $session, ?CarbonInterface $at = null): bool
    {
        if (! $enrollment->isGroupAssigned()) {
            return false;
        }

        if ($enrollment->workshop_id !== $session->workshop_id) {
            return false;
        }

        if ($session->workshop_group_id !== null && $session->workshop_group_id !== $enrollment->workshop_group_id) {
            return false;
        }

        return $session->recordingIsPublished($at) && $enrollment->recordingAccessIsActive($at);
    }
}
