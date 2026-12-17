<?php

namespace App\Http\Controllers\Parent;

use App\Enums\LearningMaterialType;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\LearningMaterial;
use App\Models\Order;
use App\Models\PaymentSetting;
use App\Models\ScreeningQuestion;
use App\Models\WorkshopSession;
use App\Services\EnrollmentStateService;
use App\Services\PaymentGatewayService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(
        Request $request,
        EnrollmentStateService $enrollmentStateService,
        PaymentGatewayService $paymentGateway,
    ): Response {
        $user = $request->user();

        $enrollments = $user->enrollments()
            ->with([
                'workshop.screeningQuestions' => fn ($query) => $query->ordered(),
                'group',
                'screeningResponse',
            ])
            ->latest()
            ->get();

        $selectedId = $request->integer('enrollment');

        /** @var Enrollment|null $enrollment */
        $enrollment = $selectedId > 0
            ? ($enrollments->firstWhere('id', $selectedId) ?? $enrollments->first())
            : $enrollments->first();

        $savedMaterialIds = $user->savedResources()
            ->pluck('learning_material_id')
            ->all();

        $enrollmentPayload = null;
        $sessions = [];
        $materials = [];

        if ($enrollment !== null) {
            $days = $enrollment->variant?->access_days ?? $enrollment->workshop->recording_access_days;
            $durationLabel = $days === 90 ? '3 Months Access' : "{$days} Days Access";

            $enrollmentPayload = [
                'id' => $enrollment->id,
                'onboarding_stage' => $enrollment->onboarding_stage->value,
                'is_recorded_seminar' => $enrollment->workshop->isRecordedSeminar(),
                'workshop' => [
                    'id' => $enrollment->workshop->id,
                    'title' => $enrollment->workshop->title,
                    'slug' => $enrollment->workshop->slug,
                    'category' => $enrollment->workshop->category,
                    'recording_access_days' => $days,
                ],
                'registration_status' => 'Registered',
                'screening_status' => match (true) {
                    $enrollment->isRegisteredPendingForm() => 'required',
                    $enrollment->isUnderReview() => 'under_review',
                    default => 'completed',
                },
                'screening_submitted_at' => $enrollment->screening_submitted_at
                    ?->timezone('Asia/Manila')
                    ->format('M j, Y · g:i A').($enrollment->screening_submitted_at ? ' PHT' : ''),
                'assigned_group' => $enrollment->isGroupAssigned() && $enrollment->group !== null
                    ? [
                        'id' => $enrollment->group->id,
                        'name' => $enrollment->group->name,
                        'assigned_at' => $enrollment->group_assigned_at?->timezone('Asia/Manila')->format('M j, Y'),
                    ]
                    : null,
                'recording_access' => $enrollment->isGroupAssigned()
                    ? [
                        'duration_label' => $durationLabel,
                        'expires_at' => $enrollment->recording_expires_at?->timezone('Asia/Manila')->format('M j, Y'),
                        'is_active' => $enrollment->recordingAccessIsActive(),
                    ]
                    : null,
                'screening_questions' => $enrollment->isRegisteredPendingForm()
                    ? $enrollment->workshop->screeningQuestions->map(fn (ScreeningQuestion $question): array => [
                        'id' => $question->id,
                        'question_text' => $question->question_text,
                        'field_type' => $question->field_type->value,
                        'options' => $question->options ?? [],
                        'is_required' => $question->is_required,
                    ])->values()->all()
                    : [],
            ];

            if ($enrollment->isGroupAssigned()) {
                $now = now();

                $sessions = WorkshopSession::query()
                    ->where('workshop_id', $enrollment->workshop_id)
                    ->where(function ($query) use ($enrollment): void {
                        $query->whereNull('workshop_group_id')
                            ->orWhere('workshop_group_id', $enrollment->workshop_group_id);
                    })
                    ->orderBy('session_number')
                    ->orderBy('starts_at')
                    ->get()
                    ->map(function (WorkshopSession $session) use ($enrollment, $enrollmentStateService, $now): array {
                        $startsAt = $session->starts_at->timezone('Asia/Manila');
                        $endsAt = $session->ends_at->timezone('Asia/Manila');
                        $canJoin = $enrollmentStateService->canJoinSession($enrollment, $session, $now);

                        $status = match (true) {
                            $now->between($session->starts_at, $session->ends_at) => 'live',
                            $now->lessThan($session->starts_at) => 'upcoming',
                            default => 'completed',
                        };

                        $recordingAvailable = $enrollmentStateService->canAccessSessionRecording($enrollment, $session, $now);

                        return [
                            'id' => $session->id,
                            'session_number' => $session->session_number,
                            'title' => $session->title,
                            'date_label' => $startsAt->format('M j, Y'),
                            'day_label' => $startsAt->format('l'),
                            'time_label' => $startsAt->format('g:i A').' – '.$endsAt->format('g:i A').' PHT',
                            'status' => $status,
                            'can_join' => $canJoin,
                            'join_opens_at_label' => $session->joinOpensAt()->timezone('Asia/Manila')->format('M j, g:i A').' PHT',
                            'recording_available' => $recordingAvailable,
                            'recording_url' => $recordingAvailable ? $session->recording_url : null,
                        ];
                    })
                    ->values()
                    ->all();

                $materials = LearningMaterial::query()
                    ->where('workshop_id', $enrollment->workshop_id)
                    ->where('is_published', true)
                    ->when(
                        ! $enrollment->workshop->isRecordedSeminar(),
                        fn ($query) => $query->where(function ($sub) use ($enrollment): void {
                            $sub->whereNull('workshop_group_id')
                                ->orWhere('workshop_group_id', $enrollment->workshop_group_id);
                        }),
                    )
                    ->orderBy('type')
                    ->orderBy('id')
                    ->get()
                    ->map(function (LearningMaterial $material) use ($enrollment, $enrollmentStateService, $savedMaterialIds, $now): array {
                        $unlocked = $enrollmentStateService->canAccessMaterial($enrollment, $material, $now);
                        $extension = $material->file_path !== null
                            ? strtolower(pathinfo($material->file_path, PATHINFO_EXTENSION))
                            : '';
                        $isVideo = in_array($extension, ['mp4', 'webm', 'mov', 'm4v', 'ogg', 'ogv'], true);

                        return [
                            'id' => $material->id,
                            'type' => $material->type->value,
                            'title' => $material->title,
                            'description' => $material->description,
                            'is_locked' => ! $unlocked,
                            'lock_reason' => ! $unlocked && $material->type === LearningMaterialType::Recording
                                ? 'Recording access period has expired.'
                                : null,
                            'has_file' => $material->file_path !== null,
                            'is_video' => $isVideo,
                            'stream_url' => $unlocked && $isVideo && $material->file_path !== null
                                ? route('materials.download', ['material' => $material, 'inline' => 1])
                                : null,
                            'download_url' => $unlocked && $material->file_path !== null
                                ? route('materials.download', $material)
                                : null,
                            'external_url' => $unlocked ? $material->external_url : null,
                            'is_saved' => in_array($material->id, $savedMaterialIds, true),
                        ];
                    })
                    ->values()
                    ->all();
            }
        }

        $paymentSetting = PaymentSetting::current();

        $orders = $user->orders()
            ->with(['workshop', 'variant', 'enrollment'])
            ->latest('id')
            ->get()
            ->map(fn (Order $order): array => [
                'id' => $order->id,
                'reference_number' => $order->reference_number,
                'workshop_title' => $order->workshop?->title ?? 'Workshop',
                'workshop_slug' => $order->workshop?->slug ?? '',
                'workshop_category' => $order->workshop?->category ?? '',
                'recording_access_days' => $order->workshop?->recording_access_days ?? 90,
                'variant_name' => $order->variant?->name,
                'amount' => (float) $order->amount,
                'currency' => $order->currency,
                'payment_method' => $order->payment_method->value,
                'payment_method_label' => $paymentSetting->isQrManual()
                    ? ($paymentSetting->qr_label ?: 'QR Payment')
                    : match ($order->payment_method) {
                        PaymentMethod::Gcash => 'GCash',
                        PaymentMethod::Maya => 'Maya',
                        PaymentMethod::Card => 'Credit / Debit Card',
                        PaymentMethod::BankTransfer => 'QR Ph / Online Banking',
                    },
                'status' => $order->status->value,
                'gateway_transaction_id' => $order->gateway_transaction_id,
                'has_enrollment' => $order->enrollment !== null,
                'paid_at' => $order->paid_at?->timezone('Asia/Manila')->format('M j, Y · g:i A'),
                'created_at' => $order->created_at?->timezone('Asia/Manila')->format('M j, Y · g:i A'),
            ])
            ->values()
            ->all();

        return Inertia::render('Parent/Dashboard', [
            'enrollments' => $enrollments->map(fn (Enrollment $item): array => [
                'id' => $item->id,
                'workshop_title' => $item->workshop->title,
                'onboarding_stage' => $item->onboarding_stage->value,
            ])->values()->all(),
            'enrollment' => $enrollmentPayload,
            'sessions' => $sessions,
            'materials' => $materials,
            'orders' => $orders,
            'paymentMode' => $paymentSetting->mode,
            'qrPayment' => $paymentSetting->isQrManual() ? [
                'label' => $paymentSetting->qr_label,
                'account_name' => $paymentSetting->qr_account_name,
                'account_number' => $paymentSetting->qr_account_number,
                'instructions' => $paymentSetting->qr_instructions,
                'image_url' => $paymentSetting->qr_image_path !== null
                    ? route('checkout.qr-image', ['v' => $paymentSetting->updated_at?->timestamp ?? 1])
                    : null,
            ] : null,
            'paymongoEnabled' => $paymentGateway->shouldUseGateway(),
        ]);
    }
}
