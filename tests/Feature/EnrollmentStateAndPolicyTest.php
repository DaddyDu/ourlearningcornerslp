<?php

use App\Enums\LearningMaterialType;
use App\Enums\OnboardingStage;
use App\Enums\OrderStatus;
use App\Enums\ScreeningFieldType;
use App\Http\Requests\Admin\AssignGroupRequest;
use App\Http\Requests\Parent\SubmitScreeningRequest;
use App\Http\Requests\Public\CheckoutRequest;
use App\Models\Enrollment;
use App\Models\LearningMaterial;
use App\Models\Order;
use App\Models\ScreeningQuestion;
use App\Models\User;
use App\Models\Workshop;
use App\Models\WorkshopGroup;
use App\Models\WorkshopSession;
use App\Services\EnrollmentStateService;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

test('enrollment state service handles stage 1 to 2 to 3 transitions idempotently and safely', function () {
    $service = app(EnrollmentStateService::class);
    $admin = User::factory()->admin()->create();
    $parent = User::factory()->create();
    $workshop = Workshop::factory()->create(['recording_access_days' => 90]);
    $group = WorkshopGroup::factory()->create(['workshop_id' => $workshop->id, 'capacity' => 1]);
    $otherWorkshopGroup = WorkshopGroup::factory()->create();

    $order = Order::factory()->create([
        'user_id' => $parent->id,
        'workshop_id' => $workshop->id,
        'status' => OrderStatus::Pending,
    ]);

    // Stage 1 provisioning is idempotent
    $enrollment = $service->provisionFromOrder($order, 'gw_123');
    $duplicate = $service->provisionFromOrder($order->fresh(), 'gw_123');

    expect($enrollment->id)->toBe($duplicate->id)
        ->and($enrollment->onboarding_stage)->toBe(OnboardingStage::RegisteredPendingForm)
        ->and($order->fresh()->status)->toBe(OrderStatus::Paid);

    // Cannot assign group before Stage 2
    expect(fn () => $service->assignGroup($enrollment, $group, $admin))
        ->toThrow(DomainException::class);

    // Stage 1 -> Stage 2
    $question = ScreeningQuestion::factory()->create(['workshop_id' => $workshop->id]);
    $response = $service->submitScreening($enrollment, [
        ['question_id' => $question->id, 'value' => 'Mateo'],
    ]);

    expect($enrollment->fresh()->onboarding_stage)->toBe(OnboardingStage::UnderReview)
        ->and($enrollment->fresh()->screening_submitted_at)->not->toBeNull()
        ->and($response->answers)->toHaveCount(1);

    // Cannot re-submit once Stage 2
    expect(fn () => $service->submitScreening($enrollment->fresh(), [
        ['question_id' => $question->id, 'value' => 'Updated'],
    ]))->toThrow(DomainException::class);

    // Cross-workshop group rejected
    expect(fn () => $service->assignGroup($enrollment->fresh(), $otherWorkshopGroup, $admin))
        ->toThrow(DomainException::class);

    // Stage 2 -> Stage 3
    $assigned = $service->assignGroup($enrollment->fresh(), $group, $admin, 'Great fit for Nonconversant.');

    expect($assigned->onboarding_stage)->toBe(OnboardingStage::GroupAssigned)
        ->and($assigned->workshop_group_id)->toBe($group->id)
        ->and($assigned->group_assigned_at)->not->toBeNull()
        ->and($assigned->recording_expires_at)->not->toBeNull()
        ->and($assigned->screeningResponse->admin_notes)->toBe('Great fit for Nonconversant.')
        ->and($assigned->screeningResponse->reviewed_by)->toBe($admin->id);

    // Group at capacity blocks additional enrollment
    $secondParent = User::factory()->create();
    $secondEnrollment = Enrollment::factory()->underReview()->create([
        'user_id' => $secondParent->id,
        'workshop_id' => $workshop->id,
    ]);

    expect(fn () => $service->assignGroup($secondEnrollment, $group, $admin))
        ->toThrow(DomainException::class);
});

test('time-gated session join and permanent handout vs expiring recording rules are enforced', function () {
    $service = app(EnrollmentStateService::class);
    $workshop = Workshop::factory()->create();
    $groupA = WorkshopGroup::factory()->create(['workshop_id' => $workshop->id]);
    $groupB = WorkshopGroup::factory()->create(['workshop_id' => $workshop->id]);

    $stageTwo = Enrollment::factory()->underReview()->create([
        'workshop_id' => $workshop->id,
    ]);

    $stageThree = Enrollment::factory()->groupAssigned()->create([
        'workshop_id' => $workshop->id,
        'workshop_group_id' => $groupA->id,
        'recording_expires_at' => now()->addDays(30),
    ]);

    $startsAt = now()->startOfSecond()->addMinutes(30);
    $sessionGroupA = WorkshopSession::factory()->create([
        'workshop_id' => $workshop->id,
        'workshop_group_id' => $groupA->id,
        'starts_at' => $startsAt,
        'ends_at' => $startsAt->copy()->addMinutes(90),
        'join_opens_minutes_before' => 60,
        'meeting_url' => 'https://zoom.example.test/j/123',
        'recording_url' => 'https://replay.example.test/123',
        'recording_available_at' => now()->subHour(),
    ]);

    $sessionGroupB = WorkshopSession::factory()->create([
        'workshop_id' => $workshop->id,
        'workshop_group_id' => $groupB->id,
        'starts_at' => $startsAt,
        'ends_at' => $startsAt->copy()->addMinutes(90),
        'meeting_url' => 'https://zoom.example.test/j/456',
    ]);

    $handout = LearningMaterial::factory()->create([
        'workshop_id' => $workshop->id,
        'workshop_group_id' => $groupA->id,
        'type' => LearningMaterialType::Handout,
        'is_published' => true,
    ]);

    $recording = LearningMaterial::factory()->create([
        'workshop_id' => $workshop->id,
        'workshop_group_id' => null,
        'type' => LearningMaterialType::Recording,
        'is_published' => true,
    ]);

    // Stage 2 cannot join or access materials
    expect($service->canJoinSession($stageTwo, $sessionGroupA))->toBeFalse()
        ->and($service->canAccessMaterial($stageTwo, $handout))->toBeFalse();

    // Stage 3 time-gated Zoom join checks
    expect($service->canJoinSession($stageThree, $sessionGroupA, $startsAt->copy()->subMinutes(61)))->toBeFalse()
        ->and($service->canJoinSession($stageThree, $sessionGroupA, $startsAt->copy()->subMinutes(60)))->toBeTrue()
        ->and($service->canJoinSession($stageThree, $sessionGroupA, $startsAt->copy()->addMinutes(90)))->toBeTrue()
        ->and($service->canJoinSession($stageThree, $sessionGroupA, $startsAt->copy()->addMinutes(91)))->toBeFalse()
        ->and($service->canJoinSession($stageThree, $sessionGroupB))->toBeFalse();

    // Recording expires after recording_expires_at, but handouts stay permanently accessible
    expect($service->canAccessMaterial($stageThree, $recording))->toBeTrue()
        ->and($service->canAccessSessionRecording($stageThree, $sessionGroupA))->toBeTrue()
        ->and($service->canAccessMaterial($stageThree, $recording, now()->addDays(31)))->toBeFalse()
        ->and($service->canAccessSessionRecording($stageThree, $sessionGroupA, now()->addDays(31)))->toBeFalse()
        ->and($service->canAccessMaterial($stageThree, $handout, now()->addDays(365)))->toBeTrue();
});

test('policies enforce stage and ownership boundaries', function () {
    $admin = User::factory()->admin()->create();
    $parentStage1 = User::factory()->create();
    $parentStage3 = User::factory()->create();
    $otherParent = User::factory()->create();

    $workshop = Workshop::factory()->create();
    $group = WorkshopGroup::factory()->create(['workshop_id' => $workshop->id]);

    $enrollmentStage1 = Enrollment::factory()->create([
        'user_id' => $parentStage1->id,
        'workshop_id' => $workshop->id,
        'onboarding_stage' => OnboardingStage::RegisteredPendingForm,
    ]);

    $enrollmentStage3 = Enrollment::factory()->groupAssigned()->create([
        'user_id' => $parentStage3->id,
        'workshop_id' => $workshop->id,
        'workshop_group_id' => $group->id,
    ]);

    $session = WorkshopSession::factory()->create([
        'workshop_id' => $workshop->id,
        'workshop_group_id' => $group->id,
        'starts_at' => now()->addMinutes(15),
        'ends_at' => now()->addMinutes(105),
        'meeting_url' => 'https://zoom.example.test/j/open',
    ]);

    $material = LearningMaterial::factory()->create([
        'workshop_id' => $workshop->id,
        'workshop_group_id' => $group->id,
        'type' => LearningMaterialType::Handout,
        'is_published' => true,
    ]);

    expect(Gate::forUser($parentStage1)->allows('submitScreening', $enrollmentStage1))->toBeTrue()
        ->and(Gate::forUser($otherParent)->allows('submitScreening', $enrollmentStage1))->toBeFalse()
        ->and(Gate::forUser($parentStage1)->allows('viewSessions', $enrollmentStage1))->toBeFalse()
        ->and(Gate::forUser($parentStage1)->allows('join', $session))->toBeFalse()
        ->and(Gate::forUser($parentStage1)->allows('download', $material))->toBeFalse()
        ->and(Gate::forUser($parentStage3)->allows('viewSessions', $enrollmentStage3))->toBeTrue()
        ->and(Gate::forUser($parentStage3)->allows('join', $session))->toBeTrue()
        ->and(Gate::forUser($parentStage3)->allows('download', $material))->toBeTrue()
        ->and(Gate::forUser($parentStage3)->allows('toggleSave', $material))->toBeTrue()
        ->and(Gate::forUser($parentStage3)->allows('assignGroup', $enrollmentStage1))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('assignGroup', $enrollmentStage1))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('download', $material))->toBeTrue();
});

test('form requests validate screening answers, checkout rules, and group assignment', function () {
    $admin = User::factory()->admin()->create();
    $parent = User::factory()->create();
    $workshop = Workshop::factory()->create();
    $group = WorkshopGroup::factory()->create(['workshop_id' => $workshop->id]);
    $otherGroup = WorkshopGroup::factory()->create();

    $question = ScreeningQuestion::factory()->create([
        'workshop_id' => $workshop->id,
        'field_type' => ScreeningFieldType::Select,
        'options' => ['English', 'Taglish'],
        'is_required' => true,
    ]);

    $enrollment = Enrollment::factory()->create([
        'user_id' => $parent->id,
        'workshop_id' => $workshop->id,
        'onboarding_stage' => OnboardingStage::RegisteredPendingForm,
    ]);

    // SubmitScreeningRequest rejects invalid option
    $screeningRequest = SubmitScreeningRequest::create(
        "/enrollments/{$enrollment->id}/screening",
        'POST',
        ['answers' => [['question_id' => $question->id, 'value' => 'InvalidOption']]],
    );
    $screeningRequest->setUserResolver(fn () => $parent);
    $route = new Route('POST', 'enrollments/{enrollment}/screening', []);
    $route->bind($screeningRequest);
    $route->setParameter('enrollment', $enrollment);
    $screeningRequest->setRouteResolver(fn () => $route);

    $screeningValidator = Validator::make($screeningRequest->all(), $screeningRequest->rules());
    $screeningValidator->after($screeningRequest->after());

    expect($screeningRequest->authorize())->toBeTrue()
        ->and($screeningValidator->fails())->toBeTrue()
        ->and($screeningValidator->errors()->has("answers.{$question->id}"))->toBeTrue();

    // AssignGroupRequest rejects group from another workshop
    $assignRequest = AssignGroupRequest::create(
        "/admin/enrollments/{$enrollment->id}/assign",
        'POST',
        ['workshop_group_id' => $otherGroup->id],
    );
    $assignRequest->setUserResolver(fn () => $admin);
    $assignRoute = new Route('POST', 'admin/enrollments/{enrollment}/assign', []);
    $assignRoute->bind($assignRequest);
    $assignRoute->setParameter('enrollment', $enrollment);
    $assignRequest->setRouteResolver(fn () => $assignRoute);

    $assignValidator = Validator::make($assignRequest->all(), $assignRequest->rules());
    $assignValidator->after($assignRequest->after());

    expect($assignRequest->authorize())->toBeTrue()
        ->and($assignValidator->fails())->toBeTrue()
        ->and($assignValidator->errors()->has('workshop_group_id'))->toBeTrue();

    // CheckoutRequest requires guest fields when unauthenticated
    $guestCheckout = CheckoutRequest::create('/checkout', 'POST', [
        'workshop_id' => $workshop->id,
        'payment_method' => 'gcash',
    ]);
    $guestCheckout->setUserResolver(fn () => null);
    $guestValidator = Validator::make($guestCheckout->all(), $guestCheckout->rules());

    expect($guestValidator->fails())->toBeTrue()
        ->and($guestValidator->errors()->hasAny(['name', 'email', 'password']))->toBeTrue();
});
