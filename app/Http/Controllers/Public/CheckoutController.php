<?php

namespace App\Http\Controllers\Public;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\CheckoutRequest;
use App\Models\Order;
use App\Models\User;
use App\Models\Workshop;
use App\Models\WorkshopGroup;
use App\Notifications\PaymentConfirmedNotification;
use App\Services\EnrollmentStateService;
use App\Services\PaymentGatewayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class CheckoutController extends Controller
{
    public function show(Workshop $workshop, PaymentGatewayService $paymentGateway): Response
    {
        abort_unless($workshop->is_active, 404);

        $workshop->load(['groups' => fn ($query) => $query->withCount('enrollments')]);

        $remainingSlots = $workshop->groups->isNotEmpty()
            ? $workshop->groups->sum(fn (WorkshopGroup $group): int => $group->remainingSlots())
            : null;

        return Inertia::render('Checkout', [
            'workshop' => [
                'id' => $workshop->id,
                'title' => $workshop->title,
                'slug' => $workshop->slug,
                'subtitle' => $workshop->subtitle,
                'category' => $workshop->category,
                'description' => $workshop->description,
                'price' => (float) $workshop->price,
                'currency' => $workshop->currency,
                'recording_access_days' => $workshop->recording_access_days,
                'remaining_slots' => $remainingSlots,
            ],
            'paymentMethods' => $paymentGateway->paymentMethodOptions(),
            'paymongoEnabled' => $paymentGateway->isConfigured(),
        ]);
    }

    public function store(CheckoutRequest $request, PaymentGatewayService $paymentGateway): SymfonyResponse
    {
        $validated = $request->validated();

        /** @var Workshop $workshop */
        $workshop = Workshop::query()->active()->findOrFail($validated['workshop_id']);

        $order = DB::transaction(function () use ($request, $validated, $workshop, $paymentGateway): Order {
            $user = $request->user();

            if ($user === null) {
                $user = User::query()->create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'] ?? null,
                    'password' => $validated['password'],
                    'role' => UserRole::Parent,
                    'timezone' => 'Asia/Manila',
                ]);
                $user->forceFill(['email_verified_at' => now()])->save();

                Auth::login($user);
            }

            return Order::query()->create([
                'user_id' => $user->id,
                'workshop_id' => $workshop->id,
                'reference_number' => $paymentGateway->generateReferenceNumber(),
                'amount' => $workshop->price,
                'currency' => $workshop->currency,
                'payment_method' => PaymentMethod::from($validated['payment_method']),
                'status' => OrderStatus::Pending,
            ]);
        });

        if ($paymentGateway->isConfigured()) {
            $session = $paymentGateway->createCheckoutSession($order);

            if ($session !== null) {
                return Inertia::location($session['checkout_url']);
            }
        }

        return redirect()->route('checkout.order', $order);
    }

    public function order(
        Request $request,
        Order $order,
        PaymentGatewayService $paymentGateway,
        EnrollmentStateService $enrollmentStateService,
    ): Response|RedirectResponse {
        abort_unless($order->user_id === Auth::id(), 403);

        if (
            $request->query('paymongo') === 'success'
            && $order->status !== OrderStatus::Paid
            && $paymentGateway->isConfigured()
            && $order->gateway_transaction_id !== null
        ) {
            $verification = $paymentGateway->verifyCheckoutSession($order->gateway_transaction_id);

            if ($verification['paid']) {
                $alreadyProvisioned = $order->enrollment !== null;
                $enrollment = $enrollmentStateService->provisionFromOrder(
                    $order,
                    $verification['payment_id'] ?? $order->gateway_transaction_id,
                );

                if (! $alreadyProvisioned) {
                    $enrollment->load(['user', 'workshop']);
                    $enrollment->user->notify(new PaymentConfirmedNotification($enrollment));
                }

                return redirect()
                    ->route('dashboard')
                    ->with('status', 'Payment confirmed via PayMongo! Complete your screening form to get matched to your group.');
            }
        }

        $order->load(['workshop', 'enrollment']);

        return Inertia::render('CheckoutOrder', [
            'order' => [
                'id' => $order->id,
                'reference_number' => $order->reference_number,
                'amount' => (float) $order->amount,
                'currency' => $order->currency,
                'payment_method' => $order->payment_method->value,
                'status' => $order->status->value,
                'paid_at' => $order->paid_at?->toIso8601String(),
                'has_enrollment' => $order->enrollment !== null,
                'workshop' => [
                    'title' => $order->workshop->title,
                    'slug' => $order->workshop->slug,
                    'category' => $order->workshop->category,
                    'recording_access_days' => $order->workshop->recording_access_days,
                ],
            ],
            'instructions' => $paymentGateway->buildPaymentInstructions($order),
            'paymongoEnabled' => $paymentGateway->isConfigured(),
            'paymongoStatus' => $request->query('paymongo'),
        ]);
    }

    public function verify(
        Order $order,
        PaymentGatewayService $paymentGateway,
        EnrollmentStateService $enrollmentStateService,
    ): SymfonyResponse {
        abort_unless($order->user_id === Auth::id(), 403);

        if ($paymentGateway->isConfigured()) {
            if ($order->gateway_transaction_id === null) {
                $session = $paymentGateway->createCheckoutSession($order);

                if ($session !== null) {
                    return Inertia::location($session['checkout_url']);
                }
            } else {
                $verification = $paymentGateway->verifyCheckoutSession($order->gateway_transaction_id);

                if (! $verification['paid']) {
                    $session = $paymentGateway->createCheckoutSession($order);

                    if ($session !== null) {
                        return Inertia::location($session['checkout_url']);
                    }

                    return back()->withErrors([
                        'payment' => 'Your PayMongo payment has not been confirmed yet.',
                    ]);
                }

                $alreadyProvisioned = $order->enrollment !== null;
                $enrollment = $enrollmentStateService->provisionFromOrder(
                    $order,
                    $verification['payment_id'] ?? $order->gateway_transaction_id,
                );

                if (! $alreadyProvisioned) {
                    $enrollment->load(['user', 'workshop']);
                    $enrollment->user->notify(new PaymentConfirmedNotification($enrollment));
                }

                return redirect()
                    ->route('dashboard')
                    ->with('status', 'Payment confirmed via PayMongo! Complete your screening form to get matched to your group.');
            }
        }

        $enrollment = $enrollmentStateService->provisionFromOrder(
            $order,
            'demo_'.$order->reference_number,
        );

        $enrollment->load(['user', 'workshop']);
        $enrollment->user->notify(new PaymentConfirmedNotification($enrollment));

        return redirect()
            ->route('dashboard')
            ->with('status', 'Payment confirmed! Complete your screening form to get matched to your group.');
    }
}
