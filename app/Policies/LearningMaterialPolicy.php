<?php

namespace App\Policies;

use App\Enums\OnboardingStage;
use App\Models\Enrollment;
use App\Models\LearningMaterial;
use App\Models\User;
use App\Services\EnrollmentStateService;

class LearningMaterialPolicy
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

    public function update(User $user, LearningMaterial $learningMaterial): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, LearningMaterial $learningMaterial): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, LearningMaterial $learningMaterial): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $this->parentCanAccess($user, $learningMaterial);
    }

    public function download(User $user, LearningMaterial $learningMaterial): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $this->parentCanAccess($user, $learningMaterial);
    }

    public function toggleSave(User $user, LearningMaterial $learningMaterial): bool
    {
        return $this->parentCanAccess($user, $learningMaterial);
    }

    private function parentCanAccess(User $user, LearningMaterial $learningMaterial): bool
    {
        /** @var Enrollment|null $enrollment */
        $enrollment = $user->enrollments()
            ->where('workshop_id', $learningMaterial->workshop_id)
            ->where('onboarding_stage', OnboardingStage::GroupAssigned)
            ->first();

        if ($enrollment === null) {
            return false;
        }

        return $this->enrollmentStateService->canAccessMaterial($enrollment, $learningMaterial);
    }
}
