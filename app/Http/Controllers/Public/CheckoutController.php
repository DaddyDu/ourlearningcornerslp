<?php

namespace App\Http\Controllers\Public;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\CheckoutRequest;
use App\Models\Order;
use App\Models\PaymentSetting;
use App\Models\User;
use App\Models\Workshop;
use App\Models\WorkshopGroup;
use App\Models\WorkshopSession;
use App\Models\WorkshopVariant;
use App\Notifications\PaymentConfirmedNotification;
use App\Services\EnrollmentStateService;
use App\Services\PaymentGatewayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CheckoutController extends Controller
{
    public function show(Workshop $workshop, PaymentGatewayService $paymentGateway): Response
    {
        abort_unless($workshop->is_active, 404);

        $workshop->load([
            'variants' => fn ($query) => $query->active()->orderBy('sort_order')->orderBy('id'),
            'groups' => fn ($query) => $query->withCount('enrollments'),
            'sessions' => fn ($query) => $query->where('starts_at', '>=', now())->orderBy('session_number')->orderBy('starts_at'),
        ]);

        $remainingSlots = $workshop->groups->isNotEmpty()
            ? $workshop->groups->sum(fn (WorkshopGroup $group): int => $group->remainingSlots())
            : null;

        /** @var WorkshopSession|null $nextSession */
        $nextSession = $workshop->sessions->first();

        $variants = $workshop->variants->map(fn (WorkshopVariant $variant): array => [
            'id' => $variant->id,
            'name' => $variant->name,
            'description' => $variant->description,
            'price' => (float) $variant->price,
            'discounted_price' => $variant->discounted_price !== null ? (float) $variant->discounted_price : null,
            'access_days' => $variant->access_days,
        ])->values()->all();

        $minPrice = $workshop->variants->isNotEmpty()
            ? (float) $workshop->variants->map(fn (WorkshopVariant $variant): float => $variant->effectivePrice())->min()
            : (float) $workshop->price;

        $sessionLines = $workshop->sessions
            ->take(3)
            ->map(fn (WorkshopSession $session): string => "Session {$session->session_number}: {$session->starts_at->timezone('Asia/Manila')->format('F j, Y (D)')}")
            ->values()
            ->all();

        $sessionTimeLabel = $nextSession !== null
            ? $nextSession->starts_at->timezone('Asia/Manila')->format('g:i A')
                .' – '
                .$nextSession->ends_at->timezone('Asia/Manila')->format('g:i A')
                .' (PHT) | Live via Zoom'
            : null;

        return Inertia::render('Checkout', [
            'workshop' => [
                'id' => $workshop->id,
                'title' => $workshop->title,
                'slug' => $workshop->slug,
                'subtitle' => $workshop->subtitle,
                'category' => $workshop->category,
                'description' => $workshop->description,
                'price' => $minPrice,
                'currency' => $workshop->currency,
                'recording_access_days' => $workshop->recording_access_days,
                'remaining_slots' => $remainingSlots,
                'session_lines' => $sessionLines,
                'session_time_label' => $sessionTimeLabel,
                'variants' => $variants,
            ],
            'paymentMethods' => $paymentGateway->paymentMethodOptions(),
            'paymongoEnabled' => $paymentGateway->shouldUseGateway(),
            'paymentMode' => PaymentSetting::current()->mode,
        ]);
    }

    public function store(CheckoutRequest $request, PaymentGatewayService $paymentGateway): SymfonyResponse
    {
        $validated = $request->validated();

        /** @var Workshop $workshop */
        $workshop = Workshop::query()
            ->active()
            ->with(['variants' => fn ($query) => $query->active()->orderBy('sort_order')->orderBy('id')])
            ->findOrFail($validated['workshop_id']);

        /** @var WorkshopVariant|null $variant */
        $variant = ! empty($validated['workshop_variant_id'])
            ? $workshop->variants->firstWhere('id', (int) $validated['workshop_variant_id'])
            : $workshop->variants->first();

        $amount = $variant !== null ? $variant->effectivePrice() : $workshop->price;

        $order = DB::transaction(function () use ($request, $validated, $workshop, $variant, $amount, $paymentGateway): Order {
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
                'child_name' => $validated['child_name'] ?? null,
                'child_age' => $validated['child_age'] ?? null,
                'workshop_id' => $workshop->id,
                'workshop_variant_id' => $variant?->id,
                'reference_number' => $paymentGateway->generateReferenceNumber(),
                'amount' => $amount,
                'currency' => $workshop->currency,
                'payment_method' => PaymentMethod::from($validated['payment_method']),
                'status' => OrderStatus::Pending,
            ]);
        });

        if ($paymentGateway->shouldUseGateway()) {
            $session = $paymentGateway->createCheckoutSession($order);

            if ($session !== null) {
                return Inertia::location($session['checkout_url']);
            }
        }

        if ($request->boolean('popup')) {
            return back()->with('orderPopup', $this->buildOrderPayload($order, $paymentGateway));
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
            && $paymentGateway->shouldUseGateway()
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

        return Inertia::render('CheckoutOrder', [
            ...$this->buildOrderPayload($order, $paymentGateway),
            'paymongoStatus' => $request->query('paymongo'),
        ]);
    }

    /**
     * @return array{
     *     order: array<string, mixed>,
     *     instructions: array<string, string>,
     *     paymentMode: string,
     *     qrPayment: array<string, string|null>|null,
     *     paymongoEnabled: bool
     * }
     */
    protected function buildOrderPayload(Order $order, PaymentGatewayService $paymentGateway): array
    {
        $order->loadMissing(['workshop', 'enrollment']);
        $paymentSetting = PaymentSetting::current();

        return [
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
            'paymentMode' => $paymentSetting->mode,
            'qrPayment' => $paymentSetting->isQrManual() ? [
                'label' => $paymentSetting->qr_label,
                'account_name' => $paymentSetting->qr_account_name,
                'account_number' => $paymentSetting->qr_account_number,
                'instructions' => $paymentSetting->qr_instructions,
                'image_url' => $paymentSetting->qr_image_path !== null
                    ? route('checkout.qr-image', ['v' => $paymentSetting->updated_at?->timestamp ?? 1])
                    : null,
            ] : null,
            'paymongoEnabled' => $paymentGateway->shouldUseGateway(),
        ];
    }

    public function qrImage(): StreamedResponse|RedirectResponse
    {
        $setting = PaymentSetting::current();

        if ($setting->qr_image_path === null) {
            abort(404);
        }

        $configuredDisk = (string) config('filesystems.materials_disk', 'local');
        $disk = Storage::disk($configuredDisk)->exists($setting->qr_image_path)
            ? $configuredDisk
            : (Storage::disk('local')->exists($setting->qr_image_path) ? 'local' : null);

        if ($disk === null) {
            abort(404);
        }

        if ($disk === 'local') {
            return Storage::disk($disk)->response($setting->qr_image_path);
        }

        return redirect()->away(Storage::disk($disk)->temporaryUrl(
            $setting->qr_image_path,
            now()->addMinutes(15),
        ));
    }

    public function verify(
        Order $order,
        PaymentGatewayService $paymentGateway,
        EnrollmentStateService $enrollmentStateService,
    ): SymfonyResponse {
        abort_unless($order->user_id === Auth::id(), 403);

        if ($paymentGateway->isQrManualMode()) {
            return back()->withErrors([
                'payment' => 'Your payment is awaiting admin validation. Once verified, you will receive an email confirmation.',
            ]);
        }

        if ($paymentGateway->shouldUseGateway()) {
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
