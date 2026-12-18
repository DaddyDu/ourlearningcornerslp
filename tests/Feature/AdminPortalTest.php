<?php

use App\Enums\LearningMaterialType;
use App\Enums\OnboardingStage;
use App\Enums\OrderStatus;
use App\Models\ActivityLog;
use App\Models\Enrollment;
use App\Models\Faq;
use App\Models\FreeResource;
use App\Models\LearningMaterial;
use App\Models\Order;
use App\Models\PaymentSetting;
use App\Models\ScreeningQuestion;
use App\Models\SocialLink;
use App\Models\User;
use App\Models\Workshop;
use App\Models\WorkshopGroup;
use App\Models\WorkshopSession;
use App\Notifications\GroupAssignedNotification;
use App\Notifications\PaymentConfirmedNotification;
use App\Notifications\RecordingPublishedNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('admin routes are protected by EnsureUserIsAdmin middleware', function () {
    $parent = User::factory()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($parent)
        ->get(route('admin.dashboard'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dashboard')
            ->has('kpis')
            ->has('enrollments')
            ->has('workshops')
            ->has('materials')
            ->has('orders')
        );
});

test('admin can approve and assign a stage 2 enrollment to a cohort group', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    $parent = User::factory()->create();
    $workshop = Workshop::factory()->create(['recording_access_days' => 90]);
    $group = WorkshopGroup::factory()->create(['workshop_id' => $workshop->id, 'capacity' => 8]);

    $enrollment = Enrollment::factory()->underReview()->create([
        'user_id' => $parent->id,
        'workshop_id' => $workshop->id,
    ]);
    $enrollment->screeningResponse()->create([
        'answers' => [['question_id' => 1, 'value' => 'Mateo']],
    ]);

    $this->actingAs($admin)
        ->post(route('admin.enrollments.assign', $enrollment), [
            'workshop_group_id' => $group->id,
            'admin_notes' => 'Matched to Nonconversant Group.',
            'recording_access_days' => 90,
        ])
        ->assertRedirect();

    expect($enrollment->fresh()->onboarding_stage)->toBe(OnboardingStage::GroupAssigned)
        ->and($enrollment->fresh()->workshop_group_id)->toBe($group->id);

    Notification::assertSentTo($parent, GroupAssignedNotification::class);
});

test('admin can create workshops, cohorts, sessions, and screening questions', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.workshops.store'), [
            'title' => 'New Cohort Workshop',
            'slug' => 'new-cohort-workshop',
            'subtitle' => 'Practical strategies',
            'category' => 'Live Online Parent Workshop',
            'description' => 'Full description',
            'price' => 3200,
            'currency' => 'PHP',
            'recording_access_days' => 90,
            'is_featured' => true,
            'is_active' => true,
        ])
        ->assertRedirect();

    $workshop = Workshop::query()->where('slug', 'new-cohort-workshop')->firstOrFail();

    $this->actingAs($admin)
        ->post(route('admin.groups.store'), [
            'workshop_id' => $workshop->id,
            'name' => 'Early Communicators',
            'capacity' => 8,
        ])
        ->assertRedirect();

    $group = $workshop->groups()->firstOrFail();

    $this->actingAs($admin)
        ->post(route('admin.sessions.store'), [
            'workshop_id' => $workshop->id,
            'workshop_group_id' => $group->id,
            'session_number' => 1,
            'title' => 'Session 1',
            'starts_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'ends_at' => now()->addDays(2)->addMinutes(90)->format('Y-m-d H:i:s'),
            'join_opens_minutes_before' => 60,
            'meeting_url' => 'https://zoom.example.test/j/100',
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->post(route('admin.screening-questions.store'), [
            'workshop_id' => $workshop->id,
            'question_text' => 'Child age group?',
            'field_type' => 'select',
            'options' => ['2-3', '4-5'],
            'is_required' => true,
            'sort_order' => 1,
        ])
        ->assertRedirect();

    expect($workshop->sessions()->count())->toBe(1)
        ->and($workshop->screeningQuestions()->count())->toBe(1);

    /** @var ScreeningQuestion $question */
    $question = $workshop->screeningQuestions()->firstOrFail();

    $this->actingAs($admin)
        ->delete(route('admin.screening-questions.destroy', $question))
        ->assertRedirect();

    expect($workshop->screeningQuestions()->count())->toBe(0);
});

test('admin can upload private handouts, publish recordings, and verify pending orders', function () {
    Notification::fake();
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $stageThreeParent = User::factory()->create();
    $pendingParent = User::factory()->create();

    $workshop = Workshop::factory()->create();
    $group = WorkshopGroup::factory()->create(['workshop_id' => $workshop->id]);

    Enrollment::factory()->groupAssigned()->create([
        'user_id' => $stageThreeParent->id,
        'workshop_id' => $workshop->id,
        'workshop_group_id' => $group->id,
    ]);

    // Upload private handout
    $this->actingAs($admin)
        ->post(route('admin.materials.store'), [
            'workshop_id' => $workshop->id,
            'workshop_group_id' => $group->id,
            'type' => LearningMaterialType::Handout->value,
            'title' => 'Play Guide PDF',
            'file' => UploadedFile::fake()->create('play-guide.pdf', 120, 'application/pdf'),
            'is_published' => true,
        ])
        ->assertRedirect();

    $handout = LearningMaterial::query()->where('title', 'Play Guide PDF')->firstOrFail();
    expect($handout->file_path)->not->toBeNull();
    Storage::disk('local')->assertExists($handout->file_path);

    // Publish recording -> notifies Stage 3 parent
    $this->actingAs($admin)
        ->post(route('admin.materials.store'), [
            'workshop_id' => $workshop->id,
            'workshop_group_id' => $group->id,
            'type' => LearningMaterialType::Recording->value,
            'title' => 'Session 1 Replay',
            'external_url' => 'https://replay.example.test/s1',
            'is_published' => true,
        ])
        ->assertRedirect();

    Notification::assertSentTo($stageThreeParent, RecordingPublishedNotification::class);

    // Verify pending order -> provisions Stage 1
    $pendingOrder = Order::factory()->create([
        'user_id' => $pendingParent->id,
        'workshop_id' => $workshop->id,
        'status' => OrderStatus::Pending,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.orders.verify', $pendingOrder))
        ->assertRedirect();

    expect($pendingOrder->fresh()->status)->toBe(OrderStatus::Paid)
        ->and($pendingOrder->fresh()->enrollment?->onboarding_stage)->toBe(OnboardingStage::RegisteredPendingForm);

    Notification::assertSentTo($pendingParent, PaymentConfirmedNotification::class);
});

test('assigning a full cohort group returns a validation error instead of failing', function () {
    $admin = User::factory()->admin()->create();
    $workshop = Workshop::factory()->create();
    $fullGroup = WorkshopGroup::factory()->create(['workshop_id' => $workshop->id, 'capacity' => 1]);

    Enrollment::factory()->groupAssigned()->create([
        'workshop_id' => $workshop->id,
        'workshop_group_id' => $fullGroup->id,
    ]);

    $pendingEnrollment = Enrollment::factory()->underReview()->create([
        'workshop_id' => $workshop->id,
    ]);

    $this->actingAs($admin)
        ->from(route('admin.dashboard'))
        ->post(route('admin.enrollments.assign', $pendingEnrollment), [
            'workshop_group_id' => $fullGroup->id,
            'recording_access_days' => 90,
        ])
        ->assertRedirect(route('admin.dashboard'))
        ->assertSessionHasErrors('workshop_group_id');
});

test('creating a session with invalid end time or mismatched group returns validation errors', function () {
    $admin = User::factory()->admin()->create();
    $workshopA = Workshop::factory()->create();
    $workshopB = Workshop::factory()->create();
    $groupB = WorkshopGroup::factory()->create(['workshop_id' => $workshopB->id]);

    $this->actingAs($admin)
        ->from(route('admin.dashboard'))
        ->post(route('admin.sessions.store'), [
            'workshop_id' => $workshopA->id,
            'workshop_group_id' => $groupB->id,
            'session_number' => 1,
            'title' => 'Invalid Session',
            'starts_at' => '2026-12-05T10:00',
            'ends_at' => '2026-12-05T09:00',
            'join_opens_minutes_before' => 60,
        ])
        ->assertRedirect(route('admin.dashboard'))
        ->assertSessionHasErrors(['workshop_group_id', 'ends_at']);
});

test('admin can update workshops, groups, sessions, materials, questions, and view uploaded attachments inline', function () {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $workshop = Workshop::factory()->create(['slug' => 'original-slug']);
    $group = WorkshopGroup::factory()->create(['workshop_id' => $workshop->id, 'name' => 'Old Group', 'capacity' => 8]);
    $session = $workshop->sessions()->create([
        'workshop_group_id' => $group->id,
        'session_number' => 1,
        'title' => 'Old Session',
        'starts_at' => now()->addDay(),
        'ends_at' => now()->addDay()->addHour(),
        'join_opens_minutes_before' => 60,
    ]);
    $question = $workshop->screeningQuestions()->create([
        'question_text' => 'Old Question?',
        'field_type' => 'text',
        'is_required' => true,
        'sort_order' => 1,
    ]);

    $this->actingAs($admin)
        ->put(route('admin.workshops.update', $workshop), [
            'title' => 'Updated Workshop',
            'slug' => 'original-slug',
            'subtitle' => 'Updated subtitle',
            'category' => 'Recorded Seminars Bundle',
            'description' => 'Updated description',
            'price' => 4500,
            'currency' => 'PHP',
            'recording_access_days' => 120,
            'is_featured' => false,
            'is_active' => true,
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->put(route('admin.groups.update', $group), [
            'name' => 'Updated Group',
            'capacity' => 12,
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->put(route('admin.sessions.update', $session), [
            'workshop_group_id' => $group->id,
            'session_number' => 2,
            'title' => 'Updated Session',
            'starts_at' => '2026-12-10T10:00',
            'ends_at' => '2026-12-10T11:30',
            'join_opens_minutes_before' => 30,
            'meeting_url' => 'https://zoom.example.test/j/999',
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->put(route('admin.screening-questions.update', $question), [
            'question_text' => 'Updated Question?',
            'field_type' => 'select',
            'options' => ['Yes', 'No'],
            'is_required' => false,
            'sort_order' => 3,
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->post(route('admin.materials.store'), [
            'workshop_id' => $workshop->id,
            'workshop_group_id' => $group->id,
            'type' => LearningMaterialType::Handout->value,
            'title' => 'Inline Handout',
            'file' => UploadedFile::fake()->create('handout.pdf', 100, 'application/pdf'),
            'is_published' => true,
        ])
        ->assertRedirect();

    $material = LearningMaterial::query()->where('title', 'Inline Handout')->firstOrFail();

    $this->actingAs($admin)
        ->get(route('materials.download', ['material' => $material, 'inline' => 1]))
        ->assertOk()
        ->assertHeader('Content-Disposition', 'inline; filename="inline-handout.pdf"');

    $this->actingAs($admin)
        ->put(route('admin.materials.update', $material), [
            'workshop_group_id' => null,
            'type' => LearningMaterialType::Handout->value,
            'title' => 'Updated Handout',
            'description' => 'Updated notes',
            'is_published' => false,
        ])
        ->assertRedirect();

    expect($workshop->fresh()->title)->toBe('Updated Workshop')
        ->and($group->fresh()->name)->toBe('Updated Group')
        ->and($session->fresh()->title)->toBe('Updated Session')
        ->and($question->fresh()->question_text)->toBe('Updated Question?')
        ->and($material->fresh()->title)->toBe('Updated Handout');
});

test('admin dashboard paginates and filters enrollments, materials, orders, and session overview server-side', function () {
    $admin = User::factory()->admin()->create();
    $workshop = Workshop::factory()->create();
    $group = WorkshopGroup::factory()->create(['workshop_id' => $workshop->id, 'capacity' => 50]);
    $session = $workshop->sessions()->create([
        'workshop_group_id' => $group->id,
        'session_number' => 1,
        'title' => 'Session 1',
        'starts_at' => now()->addDay(),
        'ends_at' => now()->addDay()->addHour(),
        'join_opens_minutes_before' => 60,
    ]);

    Enrollment::factory()->count(20)->groupAssigned()->create([
        'workshop_id' => $workshop->id,
        'workshop_group_id' => $group->id,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard', ['session_id' => $session->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dashboard')
            ->has('enrollments.data', 15)
            ->where('enrollments.total', 20)
            ->where('enrollments.last_page', 2)
            ->has('orders.data', 15)
            ->where('orders.total', 20)
            ->has('session_overview.participants.data', 10)
            ->where('session_overview.participants.total', 20)
            ->where('session_overview.participants.last_page', 2)
        );
});

test('super admin can manage co-admins with granular permissions and activity logs are recorded', function () {
    $superAdmin = User::factory()->admin()->create();

    $this->actingAs($superAdmin)
        ->post(route('admin.users.store'), [
            'name' => 'Co Admin',
            'email' => 'coadmin@ourlearningcornerslp.com',
            'role' => 'admin',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'is_super_admin' => false,
            'admin_permissions' => [
                'overview' => ['read' => true, 'write' => false, 'update' => false, 'delete' => false],
                'workshops' => ['read' => true, 'write' => true, 'update' => false, 'delete' => false],
                'materials' => ['read' => true, 'write' => false, 'update' => false, 'delete' => false],
                'users' => ['read' => false, 'write' => false, 'update' => false, 'delete' => false],
                'activity_logs' => ['read' => false, 'write' => false, 'update' => false, 'delete' => false],
            ],
        ])
        ->assertRedirect();

    /** @var User $coAdmin */
    $coAdmin = User::query()->where('email', 'coadmin@ourlearningcornerslp.com')->firstOrFail();

    expect($coAdmin->isAdmin())->toBeTrue()
        ->and($coAdmin->isSuperAdmin())->toBeFalse()
        ->and($coAdmin->hasAdminPermission('workshops', 'write'))->toBeTrue()
        ->and($coAdmin->hasAdminPermission('workshops', 'delete'))->toBeFalse()
        ->and($coAdmin->hasAdminPermission('users', 'read'))->toBeFalse();

    // Co-admin can create a workshop (write = true)
    $this->actingAs($coAdmin)
        ->post(route('admin.workshops.store'), [
            'title' => 'CoAdmin Workshop',
            'slug' => 'coadmin-workshop',
            'subtitle' => 'Created by co-admin',
            'category' => 'Individual Recorded Seminars',
            'description' => 'Desc',
            'price' => 2000,
            'currency' => 'PHP',
            'recording_access_days' => 90,
        ])
        ->assertRedirect();

    // Co-admin is blocked from deleting sessions or creating users (403)
    $workshop = Workshop::query()->where('slug', 'coadmin-workshop')->firstOrFail();
    $session = $workshop->sessions()->create([
        'session_number' => 1,
        'title' => 'S1',
        'starts_at' => now()->addDay(),
        'ends_at' => now()->addDay()->addHour(),
        'join_opens_minutes_before' => 60,
    ]);

    $this->actingAs($coAdmin)
        ->delete(route('admin.sessions.destroy', $session))
        ->assertForbidden();

    $this->actingAs($coAdmin)
        ->post(route('admin.users.store'), [
            'name' => 'Blocked User',
            'email' => 'blocked@example.com',
            'role' => 'parent',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])
        ->assertForbidden();

    // Super admin updates co-admin permissions and deletes another user
    $this->actingAs($superAdmin)
        ->put(route('admin.users.update', $coAdmin), [
            'name' => 'Co Admin Updated',
            'email' => 'coadmin@ourlearningcornerslp.com',
            'role' => 'admin',
            'is_super_admin' => false,
            'admin_permissions' => [
                'workshops' => ['read' => true, 'write' => true, 'update' => true, 'delete' => true],
            ],
        ])
        ->assertRedirect();

    expect($coAdmin->fresh()->hasAdminPermission('workshops', 'delete'))->toBeTrue();

    // Activity logs recorded user creation, workshop creation, and user update
    expect(ActivityLog::query()->where('module', 'users')->where('action', 'created')->exists())->toBeTrue()
        ->and(ActivityLog::query()->where('module', 'workshops')->where('action', 'created')->exists())->toBeTrue()
        ->and(ActivityLog::query()->where('module', 'users')->where('action', 'updated')->exists())->toBeTrue();

    // Super admin cannot delete themselves
    $this->actingAs($superAdmin)
        ->delete(route('admin.users.destroy', $superAdmin))
        ->assertSessionHasErrors('user');

    $this->actingAs($superAdmin)
        ->delete(route('admin.users.destroy', $coAdmin))
        ->assertRedirect();

    expect(User::query()->find($coAdmin->id))->toBeNull();
});

test('only super admin can dump or truncate manageable database tables', function () {
    $superAdmin = User::factory()->admin()->create();
    $coAdmin = User::factory()->admin()->create([
        'admin_permissions' => [
            'overview' => ['read' => true, 'write' => true, 'update' => true, 'delete' => true],
        ],
    ]);
    $workshop = Workshop::factory()->create();

    // Co-admin is blocked from database control endpoints
    $this->actingAs($coAdmin)
        ->post(route('admin.database.dump'), ['tables' => ['workshops']])
        ->assertForbidden();

    $this->actingAs($coAdmin)
        ->post(route('admin.database.truncate'), ['tables' => ['workshops']])
        ->assertForbidden();

    // Protected tables like users/migrations cannot be truncated even by super admin
    $this->actingAs($superAdmin)
        ->from(route('admin.dashboard'))
        ->post(route('admin.database.truncate'), ['tables' => ['users']])
        ->assertSessionHasErrors('tables.0');

    // Super admin can dump selected tables
    $dumpResponse = $this->actingAs($superAdmin)
        ->post(route('admin.database.dump'), ['tables' => ['workshops']]);

    $dumpResponse->assertOk()
        ->assertHeader('Content-Type', 'application/json');

    // Super admin can truncate selected tables
    $this->actingAs($superAdmin)
        ->post(route('admin.database.truncate'), ['tables' => ['workshops']])
        ->assertRedirect();

    expect(Workshop::query()->count())->toBe(0)
        ->and($workshop->fresh())->toBeNull()
        ->and(ActivityLog::query()->where('module', 'database')->where('action', 'truncated')->exists())->toBeTrue();
});

test('scheduling and updating a workshop session treats naive datetime-local inputs as Asia/Manila time', function () {
    $admin = User::factory()->admin()->create();
    $workshop = Workshop::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.sessions.store'), [
            'workshop_id' => $workshop->id,
            'session_number' => 1,
            'title' => 'Morning PHT Session',
            'starts_at' => '2026-08-22T10:00',
            'ends_at' => '2026-08-22T11:30',
            'join_opens_minutes_before' => 60,
        ])
        ->assertRedirect();

    $session = WorkshopSession::query()->where('title', 'Morning PHT Session')->firstOrFail();

    expect($session->starts_at->timezone('Asia/Manila')->format('Y-m-d\TH:i'))->toBe('2026-08-22T10:00')
        ->and($session->ends_at->timezone('Asia/Manila')->format('Y-m-d\TH:i'))->toBe('2026-08-22T11:30');

    $this->actingAs($admin)
        ->put(route('admin.sessions.update', $session), [
            'session_number' => 1,
            'title' => 'Morning PHT Session Updated',
            'starts_at' => '2026-08-22T10:30',
            'ends_at' => '2026-08-22T12:00',
            'join_opens_minutes_before' => 60,
        ])
        ->assertRedirect();

    $session->refresh();

    expect($session->starts_at->timezone('Asia/Manila')->format('Y-m-d\TH:i'))->toBe('2026-08-22T10:30')
        ->and($session->ends_at->timezone('Asia/Manila')->format('Y-m-d\TH:i'))->toBe('2026-08-22T12:00');
});

test('admin can create checkbox screening questions and parents can select multiple options', function () {
    $admin = User::factory()->admin()->create();
    $parent = User::factory()->create();
    $workshop = Workshop::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.screening-questions.store'), [
            'workshop_id' => $workshop->id,
            'question_text' => 'Which communication supports are you interested in?',
            'field_type' => 'checkbox',
            'options' => ['Play routines', 'Mealtime cues', 'Visual schedules'],
            'is_required' => true,
            'sort_order' => 1,
        ])
        ->assertRedirect();

    $question = ScreeningQuestion::query()->where('workshop_id', $workshop->id)->firstOrFail();

    $order = Order::factory()->paid()->create([
        'user_id' => $parent->id,
        'workshop_id' => $workshop->id,
    ]);
    $enrollment = Enrollment::factory()->create([
        'user_id' => $parent->id,
        'workshop_id' => $workshop->id,
        'order_id' => $order->id,
        'onboarding_stage' => OnboardingStage::RegisteredPendingForm,
    ]);

    $this->actingAs($parent)
        ->post(route('enrollments.screening.store', $enrollment), [
            'answers' => [
                ['question_id' => $question->id, 'value' => 'Play routines, Visual schedules'],
            ],
        ])
        ->assertRedirect();

    expect($enrollment->fresh()->onboarding_stage)->toBe(OnboardingStage::UnderReview)
        ->and($enrollment->fresh()->screeningResponse?->answers[0]['value'])->toBe('Play routines, Visual schedules');
});

test('admin can create video or image upload screening questions and view submitted files', function () {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $parent = User::factory()->create();
    $workshop = Workshop::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.screening-questions.store'), [
            'workshop_id' => $workshop->id,
            'question_text' => 'Upload a short play video of your child',
            'field_type' => 'file',
            'is_required' => true,
            'sort_order' => 1,
        ])
        ->assertRedirect();

    $question = ScreeningQuestion::query()->where('workshop_id', $workshop->id)->firstOrFail();

    $order = Order::factory()->paid()->create([
        'user_id' => $parent->id,
        'workshop_id' => $workshop->id,
    ]);
    $enrollment = Enrollment::factory()->create([
        'user_id' => $parent->id,
        'workshop_id' => $workshop->id,
        'order_id' => $order->id,
        'onboarding_stage' => OnboardingStage::RegisteredPendingForm,
    ]);

    $this->actingAs($parent)
        ->post(route('enrollments.screening.store', $enrollment), [
            'answers' => [
                [
                    'question_id' => $question->id,
                    'value' => '',
                    'file' => UploadedFile::fake()->create('play-clip.mp4', 512, 'video/mp4'),
                ],
            ],
        ])
        ->assertRedirect();

    $storedPath = $enrollment->fresh()->screeningResponse?->answers[0]['value'];

    expect($storedPath)->toStartWith("screening-responses/{$enrollment->id}/");
    Storage::disk('local')->assertExists($storedPath);

    $this->actingAs($admin)
        ->get(route('admin.enrollments.screening-file', ['enrollment' => $enrollment->id, 'questionId' => $question->id]))
        ->assertOk();
});

test('admin can manage frequently asked questions and welcome page displays published FAQs', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.faqs.store'), [
            'question' => 'Which workshop is right for my child?',
            'answer' => 'Choose the option that matches your child’s communication needs.',
            'category' => 'About Our Learning Corner',
            'is_published' => true,
            'sort_order' => 1,
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->post(route('admin.faqs.store'), [
            'question' => 'Hidden FAQ',
            'answer' => 'This answer should not be public.',
            'category' => 'Technical Support',
            'is_published' => false,
            'sort_order' => 2,
        ])
        ->assertRedirect();

    $publishedFaq = Faq::query()->where('question', 'Which workshop is right for my child?')->firstOrFail();
    $hiddenFaq = Faq::query()->where('question', 'Hidden FAQ')->firstOrFail();

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->has('faqs', 1)
            ->where('faqs.0.question', 'Which workshop is right for my child?')
        );

    $this->actingAs($admin)
        ->put(route('admin.faqs.update', $publishedFaq), [
            'question' => 'How do I choose a workshop?',
            'answer' => 'Review the recorded seminar or live workshop format.',
            'category' => 'Seminars, Workshops & Learning Materials',
            'is_published' => true,
            'sort_order' => 1,
        ])
        ->assertRedirect();

    expect($publishedFaq->fresh()->question)->toBe('How do I choose a workshop?');

    $this->actingAs($admin)
        ->delete(route('admin.faqs.destroy', $hiddenFaq))
        ->assertRedirect();

    expect(Faq::query()->find($hiddenFaq->id))->toBeNull();
});

test('admin can manage social media links and welcome page displays active links', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.social-links.store'), [
            'platform' => 'Facebook',
            'label' => 'Our Learning Corner Page',
            'url' => 'https://facebook.com/ourlearningcornerslp',
            'is_active' => true,
            'sort_order' => 1,
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->post(route('admin.social-links.store'), [
            'platform' => 'Instagram',
            'label' => '@ourlearningcorner',
            'url' => 'https://instagram.com/ourlearningcorner',
            'is_active' => false,
            'sort_order' => 2,
        ])
        ->assertRedirect();

    $facebook = SocialLink::query()->where('platform', 'Facebook')->firstOrFail();
    $instagram = SocialLink::query()->where('platform', 'Instagram')->firstOrFail();

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->has('socialLinks', 1)
            ->where('socialLinks.0.platform', 'Facebook')
            ->where('socialLinks.0.label', 'Our Learning Corner Page')
            ->where('socialLinks.0.url', 'https://facebook.com/ourlearningcornerslp')
        );

    $this->actingAs($admin)
        ->put(route('admin.social-links.update', $facebook), [
            'platform' => 'Facebook',
            'label' => 'Updated FB Page',
            'url' => 'https://facebook.com/updated-olc',
            'is_active' => true,
            'sort_order' => 1,
        ])
        ->assertRedirect();

    expect($facebook->fresh()->label)->toBe('Updated FB Page');

    $this->actingAs($admin)
        ->delete(route('admin.social-links.destroy', $instagram))
        ->assertRedirect();

    expect(SocialLink::query()->find($instagram->id))->toBeNull();
});

test('admin can switch payment control between manual qr validation and gateway mode', function () {
    Storage::fake('local');
    Notification::fake();

    $admin = User::factory()->admin()->create();
    $parent = User::factory()->create();
    $workshop = Workshop::factory()->create(['price' => 2500]);

    $this->actingAs($admin)
        ->post(route('admin.payment-control.update'), [
            'mode' => PaymentSetting::MODE_QR_MANUAL,
            'qr_label' => 'GCash / BPI QR Ph',
            'qr_account_name' => 'Our Learning Corner',
            'qr_account_number' => '0917 555 0101',
            'qr_instructions' => 'Scan QR and wait for admin validation.',
            'qr_image' => UploadedFile::fake()->image('payment-qr.png', 300, 300),
        ])
        ->assertRedirect();

    $setting = PaymentSetting::current();
    expect($setting->mode)->toBe(PaymentSetting::MODE_QR_MANUAL)
        ->and($setting->qr_label)->toBe('GCash / BPI QR Ph')
        ->and($setting->qr_image_path)->not->toBeNull();

    Storage::disk('local')->assertExists($setting->qr_image_path);

    $this->get(route('checkout.qr-image'))->assertOk();

    $this->get(route('checkout.show', $workshop))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Checkout')
            ->where('paymentMode', PaymentSetting::MODE_QR_MANUAL)
            ->has('paymentMethods', 1)
            ->where('paymentMethods.0.label', 'GCash / BPI QR Ph')
            ->where('paymentMethods.0.description', 'Scan QR and wait for admin validation.')
        );

    $this->actingAs($parent)
        ->from(route('home'))
        ->post(route('checkout.store'), [
            'workshop_id' => $workshop->id,
            'payment_method' => 'bank_transfer',
            'terms_accepted' => true,
            'popup' => true,
        ])
        ->assertRedirect(route('home'))
        ->assertSessionHas('orderPopup', fn (array $popup): bool => ($popup['paymentMode'] ?? null) === PaymentSetting::MODE_QR_MANUAL
            && ($popup['qrPayment']['label'] ?? null) === 'GCash / BPI QR Ph'
            && ($popup['order']['status'] ?? null) === 'pending');

    $order = Order::query()->where('user_id', $parent->id)->latest('id')->firstOrFail();

    $this->actingAs($parent)
        ->get(route('checkout.order', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('CheckoutOrder')
            ->where('paymentMode', PaymentSetting::MODE_QR_MANUAL)
            ->where('qrPayment.label', 'GCash / BPI QR Ph')
            ->where('qrPayment.account_name', 'Our Learning Corner')
        );

    // Parents cannot self-confirm while in manual QR mode
    $this->actingAs($parent)
        ->post(route('checkout.verify', $order))
        ->assertSessionHasErrors('payment');

    expect($order->fresh()->status)->toBe(OrderStatus::Pending);

    // Admin validates payment
    $this->actingAs($admin)
        ->post(route('admin.orders.verify', $order))
        ->assertRedirect();

    expect($order->fresh()->status)->toBe(OrderStatus::Paid)
        ->and($order->fresh()->enrollment)->not->toBeNull();

    Notification::assertSentTo($parent, PaymentConfirmedNotification::class);

    // Switch back to third-party gateway mode
    $this->actingAs($admin)
        ->post(route('admin.payment-control.update'), [
            'mode' => PaymentSetting::MODE_GATEWAY,
        ])
        ->assertRedirect();

    expect(PaymentSetting::current()->mode)->toBe(PaymentSetting::MODE_GATEWAY);
});

test('super admin can directly verify an unverified user email while co-admin cannot', function () {
    $superAdmin = User::factory()->admin()->create([
        'admin_permissions' => null,
    ]);

    $coAdmin = User::factory()->admin()->create([
        'admin_permissions' => [
            'users' => ['read' => true, 'write' => true, 'update' => true, 'delete' => false],
        ],
    ]);

    $unverifiedUser = User::factory()->unverified()->create([
        'name' => 'Pending CoAdmin',
        'email' => 'pending-coadmin@example.com',
    ]);

    expect($unverifiedUser->hasVerifiedEmail())->toBeFalse();

    $this->actingAs($coAdmin)
        ->post(route('admin.users.verify-email', $unverifiedUser))
        ->assertForbidden();

    $this->actingAs($superAdmin)
        ->post(route('admin.users.verify-email', $unverifiedUser))
        ->assertRedirect();

    expect($unverifiedUser->fresh()->hasVerifiedEmail())->toBeTrue();
});

test('materials, screening attachments, and payment qr upload and serve via s3 when configured', function () {
    Storage::fake('s3');
    config()->set('filesystems.materials_disk', 's3');

    $admin = User::factory()->admin()->create();
    $parent = User::factory()->create();
    $workshop = Workshop::factory()->create();

    // 1. Learning material upload + signed temporary URL download
    $this->actingAs($admin)
        ->post(route('admin.materials.store'), [
            'workshop_id' => $workshop->id,
            'type' => LearningMaterialType::Handout->value,
            'title' => 'S3 Handout',
            'file' => UploadedFile::fake()->create('s3-handout.pdf', 120, 'application/pdf'),
            'is_published' => true,
        ])
        ->assertRedirect();

    $material = LearningMaterial::query()->where('title', 'S3 Handout')->firstOrFail();
    Storage::disk('s3')->assertExists($material->file_path);

    $this->actingAs($admin)
        ->get(route('materials.download', ['material' => $material, 'inline' => 1]))
        ->assertRedirect();

    // 2. Payment QR upload + signed temporary URL view
    $this->actingAs($admin)
        ->post(route('admin.payment-control.update'), [
            'mode' => PaymentSetting::MODE_QR_MANUAL,
            'qr_label' => 'BPI QR',
            'qr_image' => UploadedFile::fake()->image('bpi-qr.png', 200, 200),
        ])
        ->assertRedirect();

    $qrPath = PaymentSetting::current()->qr_image_path;
    Storage::disk('s3')->assertExists($qrPath);

    $this->get(route('checkout.qr-image'))
        ->assertRedirect();

    // 3. Screening file upload + signed temporary URL view
    $this->actingAs($admin)
        ->post(route('admin.screening-questions.store'), [
            'workshop_id' => $workshop->id,
            'question_text' => 'Upload clip',
            'field_type' => 'file',
            'is_required' => true,
            'sort_order' => 1,
        ])
        ->assertRedirect();

    $question = ScreeningQuestion::query()->where('workshop_id', $workshop->id)->firstOrFail();
    $order = Order::factory()->paid()->create([
        'user_id' => $parent->id,
        'workshop_id' => $workshop->id,
    ]);
    $enrollment = Enrollment::factory()->create([
        'user_id' => $parent->id,
        'workshop_id' => $workshop->id,
        'order_id' => $order->id,
        'onboarding_stage' => OnboardingStage::RegisteredPendingForm,
    ]);

    $this->actingAs($parent)
        ->post(route('enrollments.screening.store', $enrollment), [
            'answers' => [
                [
                    'question_id' => $question->id,
                    'value' => '',
                    'file' => UploadedFile::fake()->create('clip.mp4', 256, 'video/mp4'),
                ],
            ],
        ])
        ->assertRedirect();

    $screeningPath = $enrollment->fresh()->screeningResponse?->answers[0]['value'];
    Storage::disk('s3')->assertExists($screeningPath);

    $this->actingAs($admin)
        ->get(route('admin.enrollments.screening-file', ['enrollment' => $enrollment->id, 'questionId' => $question->id]))
        ->assertRedirect();
});

test('admin can save material metadata immediately and upload large file in chunks to s3', function () {
    Storage::fake('s3');
    config()->set('filesystems.materials_disk', 's3');

    $admin = User::factory()->admin()->create();
    $workshop = Workshop::factory()->create();

    $createResponse = $this->actingAs($admin)
        ->postJson(route('admin.materials.store'), [
            'workshop_id' => $workshop->id,
            'type' => LearningMaterialType::Recording->value,
            'title' => 'Large Recorded Seminar',
            'description' => '1GB video replay',
            'is_published' => true,
            'has_pending_file' => true,
        ])
        ->assertCreated()
        ->assertJsonPath('upload_status', 'uploading');

    $materialId = $createResponse->json('id');
    $material = LearningMaterial::query()->findOrFail($materialId);
    expect($material->upload_status)->toBe('uploading');

    $uploadId = 'test_upload_123';

    $this->actingAs($admin)
        ->postJson(route('admin.materials.upload-chunk', $material), [
            'upload_id' => $uploadId,
            'chunk_index' => 0,
            'total_chunks' => 2,
            'original_name' => 'seminar-replay.mp4',
            'chunk' => UploadedFile::fake()->create('part0', 100),
        ])
        ->assertOk()
        ->assertJsonPath('status', 'uploading');

    $this->actingAs($admin)
        ->postJson(route('admin.materials.upload-chunk', $material), [
            'upload_id' => $uploadId,
            'chunk_index' => 1,
            'total_chunks' => 2,
            'original_name' => 'seminar-replay.mp4',
            'chunk' => UploadedFile::fake()->create('part1', 100),
        ])
        ->assertOk()
        ->assertJsonPath('status', 'processing');

    $material->refresh();
    expect($material->upload_status)->toBe('ready')
        ->and($material->file_path)->toStartWith('materials/')
        ->and($material->file_path)->toEndWith('.mp4');

    Storage::disk('s3')->assertExists($material->file_path);

    $this->actingAs($admin)
        ->getJson(route('admin.materials.upload-status', $material))
        ->assertOk()
        ->assertJsonPath('upload_status', 'ready');
});

test('admin can upload free resource video in chunks to s3 and parent can upload screening video in chunks', function () {
    Storage::fake('s3');
    config()->set('filesystems.materials_disk', 's3');

    $admin = User::factory()->admin()->create();
    $parent = User::factory()->create();
    $workshop = Workshop::factory()->create();

    // 1. Free Resource chunked upload
    $createFree = $this->actingAs($admin)
        ->postJson(route('admin.free-resources.store'), [
            'type' => FreeResource::TYPE_SEMINAR,
            'title' => 'Free Seminar Video',
            'description' => 'Large free video',
            'is_published' => true,
            'sort_order' => 1,
            'has_pending_file' => true,
        ])
        ->assertCreated()
        ->assertJsonPath('upload_status', 'uploading');

    $freeResource = FreeResource::query()->findOrFail($createFree->json('id'));

    $this->actingAs($admin)
        ->postJson(route('admin.free-resources.upload-chunk', $freeResource), [
            'upload_id' => 'free_up_1',
            'chunk_index' => 0,
            'total_chunks' => 2,
            'original_name' => 'free-seminar.mp4',
            'chunk' => UploadedFile::fake()->create('p0', 100),
        ])
        ->assertOk()
        ->assertJsonPath('status', 'uploading');

    $this->actingAs($admin)
        ->postJson(route('admin.free-resources.upload-chunk', $freeResource), [
            'upload_id' => 'free_up_1',
            'chunk_index' => 1,
            'total_chunks' => 2,
            'original_name' => 'free-seminar.mp4',
            'chunk' => UploadedFile::fake()->create('p1', 100),
        ])
        ->assertOk()
        ->assertJsonPath('status', 'processing');

    $freeResource->refresh();
    expect($freeResource->upload_status)->toBe('ready')
        ->and($freeResource->file_path)->toStartWith('free-resources/');
    Storage::disk('s3')->assertExists($freeResource->file_path);

    $this->actingAs($admin)
        ->getJson(route('admin.free-resources.upload-status', $freeResource))
        ->assertOk()
        ->assertJsonPath('upload_status', 'ready');

    // 2. Screening video chunked upload
    $order = Order::factory()->paid()->create([
        'user_id' => $parent->id,
        'workshop_id' => $workshop->id,
    ]);
    $enrollment = Enrollment::factory()->create([
        'user_id' => $parent->id,
        'workshop_id' => $workshop->id,
        'order_id' => $order->id,
        'onboarding_stage' => OnboardingStage::RegisteredPendingForm,
    ]);

    $this->actingAs($parent)
        ->postJson(route('enrollments.screening.upload-chunk', $enrollment), [
            'upload_id' => 'scr_up_1',
            'chunk_index' => 0,
            'total_chunks' => 2,
            'original_name' => 'child-play.mp4',
            'chunk' => UploadedFile::fake()->create('s0', 100),
        ])
        ->assertOk()
        ->assertJsonPath('status', 'uploading');

    $finalScreening = $this->actingAs($parent)
        ->postJson(route('enrollments.screening.upload-chunk', $enrollment), [
            'upload_id' => 'scr_up_1',
            'chunk_index' => 1,
            'total_chunks' => 2,
            'original_name' => 'child-play.mp4',
            'chunk' => UploadedFile::fake()->create('s1', 100),
        ])
        ->assertOk()
        ->assertJsonPath('status', 'ready');

    $screeningPath = $finalScreening->json('path');
    expect($screeningPath)->toStartWith("screening-responses/{$enrollment->id}/");
    Storage::disk('s3')->assertExists($screeningPath);
});
