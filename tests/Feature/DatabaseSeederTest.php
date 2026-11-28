<?php

use App\Enums\OnboardingStage;
use App\Enums\UserRole;
use App\Models\Enrollment;
use App\Models\Faq;
use App\Models\LearningMaterial;
use App\Models\User;
use App\Models\Workshop;
use App\Models\WorkshopSession;
use Database\Seeders\DatabaseSeeder;

test('database seeder provisions admin, catalog content, and all three onboarding stages', function () {
    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->where('email', 'teacherjacq@ourlearningcornerslp.com')->first();

    expect($admin)->not->toBeNull()
        ->and($admin->role)->toBe(UserRole::Admin)
        ->and($admin->isAdmin())->toBeTrue();

    $stageOne = enrollmentFor('stage1.parent@ourlearningcornerslp.com');
    expect($stageOne->onboarding_stage)->toBe(OnboardingStage::RegisteredPendingForm)
        ->and($stageOne->isRegisteredPendingForm())->toBeTrue()
        ->and($stageOne->workshop_group_id)->toBeNull()
        ->and($stageOne->screeningResponse)->toBeNull()
        ->and($stageOne->recordingAccessIsActive())->toBeFalse();

    $stageTwo = enrollmentFor('stage2.parent@ourlearningcornerslp.com');
    expect($stageTwo->onboarding_stage)->toBe(OnboardingStage::UnderReview)
        ->and($stageTwo->screening_submitted_at)->not->toBeNull()
        ->and($stageTwo->workshop_group_id)->toBeNull()
        ->and($stageTwo->screeningResponse)->not->toBeNull()
        ->and($stageTwo->screeningResponse->reviewed_at)->toBeNull();

    $stageThree = enrollmentFor('stage3.parent@ourlearningcornerslp.com');
    expect($stageThree->onboarding_stage)->toBe(OnboardingStage::GroupAssigned)
        ->and($stageThree->group?->name)->toBe('Nonconversant Group')
        ->and($stageThree->group_assigned_at)->not->toBeNull()
        ->and($stageThree->recordingAccessIsActive())->toBeTrue()
        ->and($stageThree->screeningResponse?->reviewer?->is($admin))->toBeTrue()
        ->and($stageThree->user->savedMaterials)->toHaveCount(1);

    expect(Workshop::query()->active()->count())->toBe(3)
        ->and(Faq::query()->published()->count())->toBe(5)
        ->and(LearningMaterial::query()->published()->count())->toBe(3);

    $openSession = WorkshopSession::query()->where('title', 'Session 1: Getting Started at Home')->first();
    $upcomingSession = WorkshopSession::query()->where('title', 'Session 2: Play Routines that Invite Communication')->first();

    expect($openSession)->not->toBeNull()
        ->and($openSession->isJoinWindowOpen())->toBeTrue()
        ->and($upcomingSession?->isJoinWindowOpen())->toBeFalse();
});

function enrollmentFor(string $email): Enrollment
{
    return User::query()
        ->where('email', $email)
        ->firstOrFail()
        ->enrollments()
        ->with(['screeningResponse.reviewer', 'group', 'user.savedMaterials'])
        ->firstOrFail();
}
