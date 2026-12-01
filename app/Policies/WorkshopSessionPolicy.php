<?php

namespace App\Policies;

use App\Enums\OnboardingStage;
use App\Models\Enrollment;
use App\Models\User;
use App\Models\WorkshopSession;
use App\Services\EnrollmentStateService;

class WorkshopSessionPolicy
{
    public function __construct(
        private readonly EnrollmentStateService $enrollmentStateService,
    ) {}

    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, WorkshopSession $workshopSession): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, WorkshopSession $workshopSession): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, WorkshopSession $workshopSession): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $enrollment = $this->activeEnrollmentForSession($user, $workshopSession);

        if ($enrollment === null) {
            return false;
        }

        return $workshopSession->workshop_group_id === null
            || $workshopSession->workshop_group_id === $enrollment->workshop_group_id;
    }

    public function join(User $user, WorkshopSession $workshopSession): bool
    {
        $enrollment = $this->activeEnrollmentForSession($user, $workshopSession);

        if ($enrollment === null) {
            return false;
        }

        return $this->enrollmentStateService->canJoinSession($enrollment, $workshopSession);
    }

    public function viewRecording(User $user, WorkshopSession $workshopSession): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $enrollment = $this->activeEnrollmentForSession($user, $workshopSession);

        if ($enrollment === null) {
            return false;
        }

        return $this->enrollmentStateService->canAccessSessionRecording($enrollment, $workshopSession);
    }

    private function activeEnrollmentForSession(User $user, WorkshopSession $workshopSession): ?Enrollment
    {
        return $user->enrollments()
            ->where('workshop_id', $workshopSession->workshop_id)
            ->where('onboarding_stage', OnboardingStage::GroupAssigned)
            ->first();
    }
}
