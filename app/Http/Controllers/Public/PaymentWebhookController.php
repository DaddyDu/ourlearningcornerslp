<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Notifications\PaymentConfirmedNotification;
use App\Services\EnrollmentStateService;
use App\Services\PaymentGatewayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        PaymentGatewayService $paymentGateway,
        EnrollmentStateService $enrollmentStateService,
    ): JsonResponse {
        $rawBody = $request->getContent();

        if ($paymentGateway->hasWebhookSecret()) {
            $isValid = $paymentGateway->verifyWebhookSignature(
                $rawBody,
                $request->header('Paymongo-Signature'),
            );

            if (! $isValid) {
                return response()->json(['message' => 'Invalid PayMongo signature.'], 401);
            }
        }

        // Handle standard PayMongo webhook event payload.
        $eventType = $request->input('data.attributes.type');

        if (is_string($eventType)) {
            if (! in_array($eventType, ['checkout_session.payment.paid', 'payment.paid'], true)) {
                return response()->json(['status' => 'ignored', 'event' => $eventType]);
            }

            $resource = $request->input('data.attributes.data', []);
            $attributes = is_array($resource['attributes'] ?? null) ? $resource['attributes'] : [];
            $metadata = is_array($attributes['metadata'] ?? null) ? $attributes['metadata'] : [];

            $referenceNumber = $attributes['reference_number']
                ?? ($metadata['reference_number'] ?? null);

            $sessionId = is_string($resource['id'] ?? null) ? $resource['id'] : null;
            $payments = is_array($attributes['payments'] ?? null) ? $attributes['payments'] : [];
            $firstPayment = is_array($payments[0] ?? null) ? $payments[0] : null;
            $paymentId = is_string($firstPayment['id'] ?? null) ? $firstPayment['id'] : $sessionId;

            $paidAmountCentavos = match ($eventType) {
                'payment.paid' => isset($attributes['amount']) ? (int) $attributes['amount'] : null,
                default => isset($firstPayment['attributes']['amount']) ? (int) $firstPayment['attributes']['amount'] : null,
            };

            /** @var Order|null $order */
            $order = Order::query()
                ->when(is_string($referenceNumber) && $referenceNumber !== '', fn ($q) => $q->where('reference_number', $referenceNumber))
                ->when(
                    (! is_string($referenceNumber) || $referenceNumber === '') && $sessionId !== null,
                    fn ($q) => $q->where('gateway_transaction_id', $sessionId),
                )
                ->first();

            if ($order === null) {
                return response()->json(['message' => 'Order not found.'], 404);
            }

            $expectedCentavos = (int) round((float) $order->amount * 100);
            if ($paidAmountCentavos !== null && $paidAmountCentavos < $expectedCentavos) {
                return response()->json(['message' => 'Paid amount mismatch.'], 422);
            }

            $alreadyProvisioned = $order->enrollment !== null;
            $enrollment = $enrollmentStateService->provisionFromOrder(
                $order,
                $paymentId ?? ('pm_'.$order->reference_number),
            );

            if (! $alreadyProvisioned) {
                $enrollment->load(['user', 'workshop']);
                $enrollment->user->notify(new PaymentConfirmedNotification($enrollment));
            }

            return response()->json([
                'status' => 'ok',
                'enrollment_id' => $enrollment->id,
            ]);
        }

        // Local/test fallback when webhook secret is not configured.
        $validated = $request->validate([
            'reference_number' => ['required', 'string', 'exists:orders,reference_number'],
            'gateway_transaction_id' => ['nullable', 'string', 'max:255'],
        ]);

        /** @var Order $order */
        $order = Order::query()
            ->where('reference_number', $validated['reference_number'])
            ->firstOrFail();

        $alreadyProvisioned = $order->enrollment !== null;
        $enrollment = $enrollmentStateService->provisionFromOrder(
            $order,
            $validated['gateway_transaction_id'] ?? ('wh_'.$order->reference_number),
        );

        if (! $alreadyProvisioned) {
            $enrollment->load(['user', 'workshop']);
            $enrollment->user->notify(new PaymentConfirmedNotification($enrollment));
        }

        return response()->json([
            'status' => 'ok',
            'enrollment_id' => $enrollment->id,
        ]);
    }
}
