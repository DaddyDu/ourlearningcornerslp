<?php

namespace App\Policies;

use App\Models\Enrollment;
use App\Models\User;

class EnrollmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Enrollment $enrollment): bool
    {
        return $user->isAdmin() || $enrollment->user_id === $user->id;
    }

    public function submitScreening(User $user, Enrollment $enrollment): bool
    {
        return $enrollment->user_id === $user->id && $enrollment->isRegisteredPendingForm();
    }

    public function review(User $user, Enrollment $enrollment): bool
    {
        return $user->isAdmin();
    }

    public function assignGroup(User $user, Enrollment $enrollment): bool
    {
        return $user->isAdmin();
    }

    public function viewSessions(User $user, Enrollment $enrollment): bool
    {
        return $user->isAdmin() || ($enrollment->user_id === $user->id && $enrollment->isGroupAssigned());
    }

    public function viewMaterials(User $user, Enrollment $enrollment): bool
    {
        return $user->isAdmin() || ($enrollment->user_id === $user->id && $enrollment->isGroupAssigned());
    }
}
