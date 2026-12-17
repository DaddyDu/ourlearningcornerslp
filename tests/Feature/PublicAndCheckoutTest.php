<?php

use App\Enums\OnboardingStage;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Enrollment;
use App\Models\Faq;
use App\Models\Order;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\Workshop;
use App\Notifications\ContactInquiryNotification;
use App\Notifications\PaymentConfirmedNotification;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

test('public home page renders active workshops, faqs, and testimonials', function () {
    Workshop::factory()->featured()->create(['title' => 'Active Cohort', 'is_active' => true]);
    Workshop::factory()->inactive()->create(['title' => 'Hidden Cohort']);
    Faq::factory()->create(['question' => 'Why screening?', 'is_published' => true]);
    Testimonial::factory()->create(['author_name' => 'Camille D.', 'is_published' => true]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->has('workshops', 1)
            ->where('workshops.0.title', 'Active Cohort')
            ->has('faqs', 1)
            ->has('testimonials', 1)
        );
});

test('contact inquiry queues notification to teacher jacq', function () {
    Notification::fake();

    $response = $this->post(route('contact.store'), [
        'name' => 'Maria Santos',
        'email' => 'maria@example.com',
        'subject' => 'Workshop question',
        'message' => 'Can my 3-year-old join?',
    ]);

    $response->assertRedirect();

    Notification::assertSentOnDemand(
        ContactInquiryNotification::class,
        function (ContactInquiryNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool {
            return $notifiable->routes['mail'] === 'teacherjacq@ourlearningcornerslp.com'
                && $notification->senderEmail === 'maria@example.com';
        },
    );
});

test('checkout page renders for active workshop and 404s for inactive workshop', function () {
    $active = Workshop::factory()->create(['is_active' => true]);
    $inactive = Workshop::factory()->inactive()->create();

    $this->get(route('checkout.show', $active))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Checkout')
            ->where('workshop.slug', $active->slug)
            ->has('paymentMethods', 4)
        );

    $this->get(route('checkout.show', $inactive))->assertNotFound();
});

test('guest can register inline during checkout and verify payment to enter stage 1', function () {
    Notification::fake();

    $workshop = Workshop::factory()->create(['price' => 3500]);

    $checkoutResponse = $this->post(route('checkout.store'), [
        'workshop_id' => $workshop->id,
        'payment_method' => 'gcash',
        'name' => 'New Parent',
        'email' => 'newparent@example.com',
        'phone' => '+639171234567',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'terms_accepted' => true,
    ]);

    /** @var Order $order */
    $order = Order::query()->where('workshop_id', $workshop->id)->firstOrFail();
    $user = User::query()->where('email', 'newparent@example.com')->firstOrFail();

    expect($user->role)->toBe(UserRole::Parent)
        ->and($order->status)->toBe(OrderStatus::Pending);

    $this->assertAuthenticatedAs($user);
    $checkoutResponse->assertRedirect(route('checkout.order', $order));

    $verifyResponse = $this->post(route('checkout.verify', $order));

    $verifyResponse->assertRedirect(route('dashboard'));

    $enrollment = Enrollment::query()->where('order_id', $order->id)->first();
    expect($enrollment)->not->toBeNull()
        ->and($enrollment->onboarding_stage)->toBe(OnboardingStage::RegisteredPendingForm)
        ->and($order->fresh()->status)->toBe(OrderStatus::Paid);

    Notification::assertSentTo($user, PaymentConfirmedNotification::class);
});

test('payment webhook provisions stage 1 enrollment idempotently', function () {
    Notification::fake();

    $user = User::factory()->create();
    $workshop = Workshop::factory()->create();
    $order = Order::factory()->create([
        'user_id' => $user->id,
        'workshop_id' => $workshop->id,
        'reference_number' => 'OLC-WEBHOOK1',
        'status' => OrderStatus::Pending,
    ]);

    $this->postJson(route('webhooks.payment'), [
        'reference_number' => 'OLC-WEBHOOK1',
        'gateway_transaction_id' => 'gw_tx_001',
    ])->assertOk()->assertJson(['status' => 'ok']);

    $this->postJson(route('webhooks.payment'), [
        'reference_number' => 'OLC-WEBHOOK1',
        'gateway_transaction_id' => 'gw_tx_001',
    ])->assertOk()->assertJson(['status' => 'ok']);

    expect(Enrollment::query()->where('order_id', $order->id)->count())->toBe(1)
        ->and($order->fresh()->status)->toBe(OrderStatus::Paid);

    Notification::assertSentToTimes($user, PaymentConfirmedNotification::class, 1);
});

test('checkout creates paymongo checkout session when configured and verifies on return', function () {
    Notification::fake();

    config()->set('services.paymongo.secret_key', 'sk_test_example123');
    config()->set('services.paymongo.base_url', 'https://api.paymongo.com/v1');

    Http::fake([
        'https://api.paymongo.com/v1/checkout_sessions' => Http::response([
            'data' => [
                'id' => 'cs_test_abc123',
                'attributes' => [
                    'checkout_url' => 'https://checkout.paymongo.com/cs_test_abc123',
                ],
            ],
        ], 200),
        'https://api.paymongo.com/v1/checkout_sessions/cs_test_abc123' => Http::response([
            'data' => [
                'id' => 'cs_test_abc123',
                'attributes' => [
                    'payment_status' => 'paid',
                    'payments' => [
                        [
                            'id' => 'pay_test_xyz789',
                            'attributes' => [
                                'status' => 'paid',
                                'amount' => 350000,
                            ],
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $workshop = Workshop::factory()->create(['price' => 3500]);
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('checkout.store'), [
        'workshop_id' => $workshop->id,
        'payment_method' => 'gcash',
        'terms_accepted' => true,
    ]);

    $response->assertRedirect('https://checkout.paymongo.com/cs_test_abc123');

    /** @var Order $order */
    $order = Order::query()->where('user_id', $user->id)->firstOrFail();
    expect($order->gateway_transaction_id)->toBe('cs_test_abc123');

    $this->actingAs($user)
        ->get(route('checkout.order', ['order' => $order->id, 'paymongo' => 'success']))
        ->assertRedirect(route('dashboard'));

    expect($order->fresh()->status)->toBe(OrderStatus::Paid)
        ->and($order->fresh()->gateway_transaction_id)->toBe('pay_test_xyz789')
        ->and(Enrollment::query()->where('order_id', $order->id)->exists())->toBeTrue();

    Notification::assertSentTo($user, PaymentConfirmedNotification::class);
});

test('paymongo webhook verifies hmac signature and rejects invalid signatures', function () {
    Notification::fake();

    config()->set('services.paymongo.secret_key', 'sk_test_example123');
    config()->set('services.paymongo.webhook_secret', 'whsec_test_secret');

    $user = User::factory()->create();
    $workshop = Workshop::factory()->create(['price' => 3500]);
    $order = Order::factory()->create([
        'user_id' => $user->id,
        'workshop_id' => $workshop->id,
        'reference_number' => 'OLC-PM123456',
        'amount' => 3500,
        'status' => OrderStatus::Pending,
    ]);

    $payload = json_encode([
        'data' => [
            'attributes' => [
                'type' => 'checkout_session.payment.paid',
                'data' => [
                    'id' => 'cs_test_999',
                    'attributes' => [
                        'reference_number' => 'OLC-PM123456',
                        'payments' => [
                            [
                                'id' => 'pay_test_999',
                                'attributes' => [
                                    'amount' => 350000,
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ], JSON_THROW_ON_ERROR);

    // Invalid signature -> 401
    $this->call(
        'POST',
        route('webhooks.payment'),
        [],
        [],
        [],
        [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_PAYMONGO_SIGNATURE' => 't='.time().',te=invalid,li=',
        ],
        $payload,
    )->assertUnauthorized();

    expect($order->fresh()->status)->toBe(OrderStatus::Pending);

    // Valid signature -> 200 and Stage 1 provisioned
    $timestamp = (string) time();
    $signature = hash_hmac('sha256', "{$timestamp}.{$payload}", 'whsec_test_secret');

    $this->call(
        'POST',
        route('webhooks.payment'),
        [],
        [],
        [],
        [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_PAYMONGO_SIGNATURE' => "t={$timestamp},te={$signature},li=",
        ],
        $payload,
    )->assertOk()->assertJson(['status' => 'ok']);

    expect($order->fresh()->status)->toBe(OrderStatus::Paid)
        ->and($order->fresh()->gateway_transaction_id)->toBe('pay_test_999')
        ->and(Enrollment::query()->where('order_id', $order->id)->exists())->toBeTrue();

    Notification::assertSentToTimes($user, PaymentConfirmedNotification::class, 1);
});

test('already enrolled parent cannot create duplicate checkout and existing pending order verifies without duplicate key error', function () {
    Notification::fake();

    $user = User::factory()->create();
    $workshop = Workshop::factory()->create(['price' => 3500]);

    $existingEnrollment = Enrollment::factory()->underReview()->create([
        'user_id' => $user->id,
        'workshop_id' => $workshop->id,
    ]);

    $this->actingAs($user)
        ->from(route('checkout.show', $workshop))
        ->post(route('checkout.store'), [
            'workshop_id' => $workshop->id,
            'payment_method' => 'gcash',
            'terms_accepted' => true,
        ])
        ->assertRedirect(route('checkout.show', $workshop))
        ->assertSessionHasErrors('workshop_id');

    // If a pending order already existed from before, verifying it should not throw UniqueConstraintViolationException.
    $pendingOrder = Order::factory()->create([
        'user_id' => $user->id,
        'workshop_id' => $workshop->id,
        'status' => OrderStatus::Pending,
    ]);

    $this->actingAs($user)
        ->post(route('checkout.verify', $pendingOrder))
        ->assertRedirect(route('dashboard'));

    expect($pendingOrder->fresh()->status)->toBe(OrderStatus::Paid)
        ->and(Enrollment::query()->where('user_id', $user->id)->where('workshop_id', $workshop->id)->count())->toBe(1)
        ->and($existingEnrollment->fresh()->id)->toBe($existingEnrollment->id);
});

test('checkout requires accepting terms and conditions', function () {
    $user = User::factory()->create();
    $workshop = Workshop::factory()->create(['price' => 3500]);

    $this->actingAs($user)
        ->from(route('checkout.show', $workshop))
        ->post(route('checkout.store'), [
            'workshop_id' => $workshop->id,
            'payment_method' => 'gcash',
            'terms_accepted' => false,
        ])
        ->assertRedirect(route('checkout.show', $workshop))
        ->assertSessionHasErrors('terms_accepted');
});

test('checkout prevents duplicate order when workshop already has a pending order for the customer', function () {
    $user = User::factory()->create();
    $workshop = Workshop::factory()->create(['price' => 3500]);

    Order::factory()->create([
        'user_id' => $user->id,
        'workshop_id' => $workshop->id,
        'reference_number' => 'OLC-DUP001',
        'status' => OrderStatus::Pending,
    ]);

    $this->actingAs($user)
        ->from(route('checkout.show', $workshop))
        ->post(route('checkout.store'), [
            'workshop_id' => $workshop->id,
            'payment_method' => 'bank_transfer',
            'terms_accepted' => true,
        ])
        ->assertRedirect(route('checkout.show', $workshop))
        ->assertSessionHasErrors([
            'workshop_id' => 'This workshop is already registered (Ref: OLC-DUP001) and waiting for payment/confirmation.',
        ]);

    expect(Order::query()->where('user_id', $user->id)->where('workshop_id', $workshop->id)->count())->toBe(1);
});
