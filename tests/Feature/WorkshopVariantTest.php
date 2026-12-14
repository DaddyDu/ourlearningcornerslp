<?php

use App\Enums\LearningMaterialType;
use App\Enums\OnboardingStage;
use App\Models\LearningMaterial;
use App\Models\Order;
use App\Models\User;
use App\Models\Workshop;
use App\Models\WorkshopVariant;
use App\Services\EnrollmentStateService;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

test('admin can create, update, and delete multiple workshop pricing variants', function () {
    $admin = User::factory()->admin()->create();
    $workshop = Workshop::factory()->create(['price' => 3500]);

    $this->actingAs($admin)
        ->post(route('admin.variants.store'), [
            'workshop_id' => $workshop->id,
            'name' => '2 Weeks Access',
            'description' => 'Access for 2 weeks.',
            'price' => 1100,
            'access_days' => 14,
            'is_active' => true,
            'sort_order' => 1,
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->post(route('admin.variants.store'), [
            'workshop_id' => $workshop->id,
            'name' => '1 Month Access',
            'description' => 'Access for 1 month.',
            'price' => 1500,
            'access_days' => 30,
            'is_active' => true,
            'sort_order' => 2,
        ])
        ->assertRedirect();

    expect($workshop->variants()->count())->toBe(2)
        ->and((float) $workshop->fresh()->price)->toBe(1100.0);

    $variant = WorkshopVariant::query()->where('name', '2 Weeks Access')->firstOrFail();

    $this->actingAs($admin)
        ->put(route('admin.variants.update', $variant), [
            'name' => '3 Weeks Access',
            'description' => 'Updated description.',
            'price' => 1250,
            'access_days' => 21,
            'is_active' => true,
            'sort_order' => 1,
        ])
        ->assertRedirect();

    expect($variant->fresh()->name)->toBe('3 Weeks Access')
        ->and((float) $workshop->fresh()->price)->toBe(1250.0);

    $this->actingAs($admin)
        ->delete(route('admin.variants.destroy', $variant))
        ->assertRedirect();

    expect($workshop->variants()->count())->toBe(1)
        ->and((float) $workshop->fresh()->price)->toBe(1500.0);
});

test('checkout uses selected workshop variant price and stores child details', function () {
    Notification::fake();

    $workshop = Workshop::factory()->create(['price' => 3500]);
    $variant = WorkshopVariant::query()->create([
        'workshop_id' => $workshop->id,
        'name' => '6 Months Access',
        'description' => 'Access for 6 months.',
        'price' => 3000,
        'access_days' => 180,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $this->post(route('checkout.store'), [
        'workshop_id' => $workshop->id,
        'workshop_variant_id' => $variant->id,
        'payment_method' => 'gcash',
        'name' => 'Juan Dela Cruz',
        'email' => 'juan@example.com',
        'child_name' => 'Juan Jr.',
        'child_age' => '4 years old',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'terms_accepted' => true,
    ])->assertRedirect();

    $order = Order::query()->where('workshop_variant_id', $variant->id)->first();

    expect($order)->not->toBeNull()
        ->and((float) $order->amount)->toBe(3000.0)
        ->and($order->child_name)->toBe('Juan Jr.')
        ->and($order->child_age)->toBe('4 years old');
});

test('checkout rejects variant from another workshop', function () {
    $workshopA = Workshop::factory()->create();
    $workshopB = Workshop::factory()->create();

    $variantB = WorkshopVariant::query()->create([
        'workshop_id' => $workshopB->id,
        'name' => 'Other Workshop Variant',
        'price' => 999,
        'access_days' => 30,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $this->post(route('checkout.store'), [
        'workshop_id' => $workshopA->id,
        'workshop_variant_id' => $variantB->id,
        'payment_method' => 'gcash',
        'name' => 'Maria Santos',
        'email' => 'maria@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'terms_accepted' => true,
    ])->assertSessionHasErrors('workshop_variant_id');
});

test('admin can copy pricing variants from another workshop', function () {
    $admin = User::factory()->admin()->create();
    $sourceWorkshop = Workshop::factory()->create(['price' => 1100]);
    $targetWorkshop = Workshop::factory()->create(['price' => 3500]);

    WorkshopVariant::query()->create([
        'workshop_id' => $sourceWorkshop->id,
        'name' => '2 Weeks Access',
        'description' => 'Two weeks replay.',
        'price' => 1100,
        'access_days' => 14,
        'is_active' => true,
        'sort_order' => 1,
    ]);
    WorkshopVariant::query()->create([
        'workshop_id' => $sourceWorkshop->id,
        'name' => '1 Month Access',
        'description' => 'One month replay.',
        'price' => 1500,
        'access_days' => 30,
        'is_active' => true,
        'sort_order' => 2,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.workshops.copy-variants', $targetWorkshop), [
            'source_workshop_id' => $sourceWorkshop->id,
            'replace_existing' => false,
        ])
        ->assertRedirect();

    expect($targetWorkshop->variants()->count())->toBe(2)
        ->and((float) $targetWorkshop->fresh()->price)->toBe(1100.0);
});

test('recorded seminar orders auto-unlock materials and recordings without admin group assignment', function () {
    $parent = User::factory()->create();
    $workshop = Workshop::factory()->create([
        'category' => 'Individual Recorded Seminars',
        'recording_access_days' => 30,
    ]);
    $variant = WorkshopVariant::query()->create([
        'workshop_id' => $workshop->id,
        'name' => '2 Weeks Access',
        'price' => 1100,
        'access_days' => 14,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $material = LearningMaterial::query()->create([
        'workshop_id' => $workshop->id,
        'type' => LearningMaterialType::Recording,
        'title' => 'Recorded Seminar Replay',
        'external_url' => 'https://example.com/replay',
        'is_published' => true,
    ]);

    $order = Order::factory()->create([
        'user_id' => $parent->id,
        'workshop_id' => $workshop->id,
        'workshop_variant_id' => $variant->id,
        'amount' => 1100,
    ]);

    $service = app(EnrollmentStateService::class);
    $enrollment = $service->provisionFromOrder($order, 'TXN-REC-1');

    expect($enrollment->onboarding_stage)->toBe(OnboardingStage::GroupAssigned)
        ->and($enrollment->workshop_group_id)->toBeNull()
        ->and($enrollment->group_assigned_at)->not->toBeNull()
        ->and($enrollment->recording_expires_at)->not->toBeNull()
        ->and($service->canAccessMaterial($enrollment, $material))->toBeTrue();
});

test('admin dashboard loads participants and materials for recorded seminars without selecting a session', function () {
    $admin = User::factory()->admin()->create();
    $parent = User::factory()->create(['name' => 'Recorded Learner']);

    $recordedWorkshop = Workshop::factory()->create([
        'title' => 'Bundle Replay Seminar',
        'category' => 'Recorded Seminars Bundle',
    ]);

    LearningMaterial::query()->create([
        'workshop_id' => $recordedWorkshop->id,
        'type' => LearningMaterialType::Handout,
        'title' => 'Bundle Handout PDF',
        'external_url' => 'https://example.com/handout.pdf',
        'is_published' => true,
    ]);

    $order = Order::factory()->create([
        'user_id' => $parent->id,
        'workshop_id' => $recordedWorkshop->id,
    ]);
    app(EnrollmentStateService::class)->provisionFromOrder($order, 'TXN-REC-2');

    $this->actingAs($admin)
        ->get(route('admin.dashboard', ['workshop_id' => $recordedWorkshop->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('session_overview.workshop_id', $recordedWorkshop->id)
            ->where('session_overview.session_id', null)
            ->has('session_overview.participants.data', 1)
            ->has('session_overview.materials.data', 1));
});

test('pricing variant discounted price is validated, synced to base price, and charged at checkout', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    $workshop = Workshop::factory()->create(['price' => 2000]);

    // Discounted price must be strictly less than original price
    $this->actingAs($admin)
        ->post(route('admin.variants.store'), [
            'workshop_id' => $workshop->id,
            'name' => 'Promo Tier',
            'price' => 1500,
            'discounted_price' => 1600,
            'access_days' => 30,
        ])
        ->assertSessionHasErrors('discounted_price');

    $this->actingAs($admin)
        ->post(route('admin.variants.store'), [
            'workshop_id' => $workshop->id,
            'name' => 'Promo Tier',
            'price' => 1500,
            'discounted_price' => 1100,
            'access_days' => 30,
            'is_active' => true,
            'sort_order' => 1,
        ])
        ->assertRedirect();

    $variant = WorkshopVariant::query()->where('workshop_id', $workshop->id)->firstOrFail();

    expect((float) $workshop->fresh()->price)->toBe(1100.0)
        ->and($variant->effectivePrice())->toBe(1100.0);

    $this->post(route('checkout.store'), [
        'workshop_id' => $workshop->id,
        'workshop_variant_id' => $variant->id,
        'payment_method' => 'gcash',
        'name' => 'Discount Buyer',
        'email' => 'discount@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'terms_accepted' => true,
    ])->assertRedirect();

    $order = Order::query()->where('workshop_variant_id', $variant->id)->firstOrFail();

    expect((float) $order->amount)->toBe(1100.0);
});
