<?php

use App\Enums\LearningMaterialType;
use App\Enums\OnboardingStage;
use App\Models\Enrollment;
use App\Models\LearningMaterial;
use App\Models\Order;
use App\Models\SavedResource;
use App\Models\ScreeningQuestion;
use App\Models\User;
use App\Models\Workshop;
use App\Models\WorkshopGroup;
use App\Models\WorkshopSession;
use App\Notifications\ScreeningSubmittedNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('stage 1 parent sees screening required and no sessions or materials', function () {
    $parent = User::factory()->create();
    $workshop = Workshop::factory()->create();
    ScreeningQuestion::factory()->create(['workshop_id' => $workshop->id]);
    Enrollment::factory()->create([
        'user_id' => $parent->id,
        'workshop_id' => $workshop->id,
        'onboarding_stage' => OnboardingStage::RegisteredPendingForm,
    ]);

    $this->actingAs($parent)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Parent/Dashboard')
            ->where('enrollment.onboarding_stage', 1)
            ->where('enrollment.screening_status', 'required')
            ->has('enrollment.screening_questions', 1)
            ->has('sessions', 0)
            ->has('materials', 0)
        );
});

test('parent can submit screening form to transition from stage 1 to stage 2', function () {
    Notification::fake();

    $parent = User::factory()->create();
    $workshop = Workshop::factory()->create();
    $question = ScreeningQuestion::factory()->create([
        'workshop_id' => $workshop->id,
        'is_required' => true,
    ]);
    $enrollment = Enrollment::factory()->create([
        'user_id' => $parent->id,
        'workshop_id' => $workshop->id,
        'onboarding_stage' => OnboardingStage::RegisteredPendingForm,
    ]);

    $this->actingAs($parent)
        ->post(route('enrollments.screening.store', $enrollment), [
            'answers' => [
                ['question_id' => $question->id, 'value' => 'Sofia'],
            ],
        ])
        ->assertRedirect(route('dashboard', ['enrollment' => $enrollment->id]));

    expect($enrollment->fresh()->onboarding_stage)->toBe(OnboardingStage::UnderReview)
        ->and($enrollment->fresh()->screeningResponse)->not->toBeNull();

    Notification::assertSentTo($parent, ScreeningSubmittedNotification::class);
});

test('time-gated session join allows stage 3 parent inside window and blocks outside window or earlier stages', function () {
    $workshop = Workshop::factory()->create();
    $group = WorkshopGroup::factory()->create(['workshop_id' => $workshop->id]);

    $stageTwoParent = User::factory()->create();
    Enrollment::factory()->underReview()->create([
        'user_id' => $stageTwoParent->id,
        'workshop_id' => $workshop->id,
    ]);

    $stageThreeParent = User::factory()->create();
    Enrollment::factory()->groupAssigned()->create([
        'user_id' => $stageThreeParent->id,
        'workshop_id' => $workshop->id,
        'workshop_group_id' => $group->id,
    ]);

    $openSession = WorkshopSession::factory()->create([
        'workshop_id' => $workshop->id,
        'workshop_group_id' => $group->id,
        'starts_at' => now()->addMinutes(20),
        'ends_at' => now()->addMinutes(110),
        'join_opens_minutes_before' => 60,
        'meeting_url' => 'https://zoom.example.test/j/live-room',
    ]);

    $futureSession = WorkshopSession::factory()->create([
        'workshop_id' => $workshop->id,
        'workshop_group_id' => $group->id,
        'starts_at' => now()->addDays(2),
        'ends_at' => now()->addDays(2)->addMinutes(90),
        'join_opens_minutes_before' => 60,
        'meeting_url' => 'https://zoom.example.test/j/future-room',
    ]);

    $this->actingAs($stageTwoParent)
        ->get(route('sessions.join', $openSession))
        ->assertForbidden();

    $this->actingAs($stageThreeParent)
        ->get(route('sessions.join', $futureSession))
        ->assertForbidden();

    $this->actingAs($stageThreeParent)
        ->get(route('sessions.join', $openSession))
        ->assertRedirect('https://zoom.example.test/j/live-room');
});

test('protected material download streams private files for stage 3 and enforces recording expiration', function () {
    Storage::fake('local');
    Storage::disk('local')->put('handouts/guide.pdf', 'pdf-bytes');
    Storage::disk('local')->put('recordings/session1.mp4', 'video-bytes');

    $workshop = Workshop::factory()->create();
    $group = WorkshopGroup::factory()->create(['workshop_id' => $workshop->id]);

    $stageOneParent = User::factory()->create();
    Enrollment::factory()->create([
        'user_id' => $stageOneParent->id,
        'workshop_id' => $workshop->id,
        'onboarding_stage' => OnboardingStage::RegisteredPendingForm,
    ]);

    $stageThreeParent = User::factory()->create();
    Enrollment::factory()->groupAssigned()->create([
        'user_id' => $stageThreeParent->id,
        'workshop_id' => $workshop->id,
        'workshop_group_id' => $group->id,
        'recording_expires_at' => now()->subDay(),
    ]);

    $handout = LearningMaterial::factory()->create([
        'workshop_id' => $workshop->id,
        'workshop_group_id' => $group->id,
        'type' => LearningMaterialType::Handout,
        'title' => 'Home Guide',
        'file_path' => 'handouts/guide.pdf',
        'is_published' => true,
    ]);

    $recording = LearningMaterial::factory()->create([
        'workshop_id' => $workshop->id,
        'workshop_group_id' => $group->id,
        'type' => LearningMaterialType::Recording,
        'title' => 'Session 1 Replay',
        'file_path' => 'recordings/session1.mp4',
        'is_published' => true,
    ]);

    $this->actingAs($stageOneParent)
        ->get(route('materials.download', $handout))
        ->assertForbidden();

    // Handout remains permanently downloadable after recording access expires
    $this->actingAs($stageThreeParent)
        ->get(route('materials.download', $handout))
        ->assertOk()
        ->assertDownload('home-guide.pdf');

    // Expired recording is blocked
    $this->actingAs($stageThreeParent)
        ->get(route('materials.download', $recording))
        ->assertForbidden();
});

test('stage 3 parent can toggle saved resource bookmarks', function () {
    $workshop = Workshop::factory()->create();
    $group = WorkshopGroup::factory()->create(['workshop_id' => $workshop->id]);

    $parent = User::factory()->create();
    Enrollment::factory()->groupAssigned()->create([
        'user_id' => $parent->id,
        'workshop_id' => $workshop->id,
        'workshop_group_id' => $group->id,
    ]);

    $material = LearningMaterial::factory()->create([
        'workshop_id' => $workshop->id,
        'workshop_group_id' => $group->id,
        'type' => LearningMaterialType::ResourceLink,
        'external_url' => 'https://example.test/checklist',
        'is_published' => true,
    ]);

    $this->actingAs($parent)
        ->post(route('resources.toggle-save', $material))
        ->assertRedirect();

    expect(SavedResource::query()->where('user_id', $parent->id)->where('learning_material_id', $material->id)->exists())->toBeTrue();

    $this->actingAs($parent)
        ->post(route('resources.toggle-save', $material))
        ->assertRedirect();

    expect(SavedResource::query()->where('user_id', $parent->id)->where('learning_material_id', $material->id)->exists())->toBeFalse();
});

test('parent dashboard lists only the authenticated users orders and transactions', function () {
    $parent = User::factory()->create();
    $otherParent = User::factory()->create();
    $workshop = Workshop::factory()->create(['title' => 'Speech Play Lab']);

    $paidOrder = Order::factory()->paid()->create([
        'user_id' => $parent->id,
        'workshop_id' => $workshop->id,
        'reference_number' => 'OLC-PAID01',
        'amount' => 3000,
    ]);

    $pendingOrder = Order::factory()->create([
        'user_id' => $parent->id,
        'workshop_id' => $workshop->id,
        'reference_number' => 'OLC-PEND02',
        'amount' => 1500,
    ]);

    Order::factory()->paid()->create([
        'user_id' => $otherParent->id,
        'workshop_id' => $workshop->id,
        'reference_number' => 'OLC-OTHER9',
    ]);

    $this->actingAs($parent)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Parent/Dashboard')
            ->has('orders', 2)
            ->where('orders.0.reference_number', $pendingOrder->reference_number)
            ->where('orders.1.reference_number', $paidOrder->reference_number)
        );
});
