<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\PaymentSetting;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class PaymentGatewayService
{
    public function generateReferenceNumber(): string
    {
        return 'OLC-'.strtoupper(Str::random(8));
    }

    public function isConfigured(): bool
    {
        return filled(config('services.paymongo.secret_key'));
    }

    public function isQrManualMode(): bool
    {
        return PaymentSetting::current()->isQrManual();
    }

    public function shouldUseGateway(): bool
    {
        return ! $this->isQrManualMode() && $this->isConfigured();
    }

    public function hasWebhookSecret(): bool
    {
        return filled(config('services.paymongo.webhook_secret'));
    }

    /**
     * Create a PayMongo Checkout Session for the given pending order.
     *
     * @return array{id: string, checkout_url: string}|null
     */
    public function createCheckoutSession(Order $order): ?array
    {
        $secretKey = config('services.paymongo.secret_key');

        if (! is_string($secretKey) || $secretKey === '') {
            return null;
        }

        $order->loadMissing(['user', 'workshop']);

        $amountInCentavos = (int) round((float) $order->amount * 100);
        $baseUrl = rtrim((string) config('services.paymongo.base_url', 'https://api.paymongo.com/v1'), '/');

        $billing = array_filter([
            'name' => $order->user->name,
            'email' => $order->user->email,
            'phone' => $order->user->phone,
        ], fn (?string $value): bool => filled($value));

        $payload = [
            'data' => [
                'attributes' => [
                    'billing' => $billing,
                    'send_email_receipt' => true,
                    'show_description' => true,
                    'show_line_items' => true,
                    'description' => "Our Learning Corner — {$order->workshop->title} ({$order->reference_number})",
                    'reference_number' => $order->reference_number,
                    'line_items' => [
                        [
                            'currency' => strtoupper($order->currency),
                            'amount' => $amountInCentavos,
                            'name' => $order->workshop->title,
                            'quantity' => 1,
                        ],
                    ],
                    'payment_method_types' => $this->mapPaymentMethodTypes($order->payment_method),
                    'success_url' => route('checkout.order', ['order' => $order->id, 'paymongo' => 'success']),
                    'cancel_url' => route('checkout.order', ['order' => $order->id, 'paymongo' => 'cancelled']),
                    'metadata' => [
                        'order_id' => (string) $order->id,
                        'reference_number' => $order->reference_number,
                        'workshop_id' => (string) $order->workshop_id,
                    ],
                ],
            ],
        ];

        $response = Http::withBasicAuth($secretKey, '')
            ->acceptJson()
            ->timeout(15)
            ->post("{$baseUrl}/checkout_sessions", $payload);

        if ($response->failed()) {
            throw new RuntimeException('Unable to initialize PayMongo checkout session: '.$response->body());
        }

        $sessionId = $response->json('data.id');
        $checkoutUrl = $response->json('data.attributes.checkout_url');

        if (! is_string($sessionId) || ! is_string($checkoutUrl)) {
            throw new RuntimeException('Unexpected PayMongo checkout session response.');
        }

        $order->update([
            'gateway_transaction_id' => $sessionId,
        ]);

        return [
            'id' => $sessionId,
            'checkout_url' => $checkoutUrl,
        ];
    }

    /**
     * Retrieve a PayMongo Checkout Session and check whether it is paid.
     *
     * @return array{paid: bool, payment_id: string|null, amount_centavos: int|null}
     */
    public function verifyCheckoutSession(string $sessionId): array
    {
        $secretKey = config('services.paymongo.secret_key');

        if (! is_string($secretKey) || $secretKey === '') {
            return ['paid' => false, 'payment_id' => null, 'amount_centavos' => null];
        }

        $baseUrl = rtrim((string) config('services.paymongo.base_url', 'https://api.paymongo.com/v1'), '/');

        try {
            $response = Http::withBasicAuth($secretKey, '')
                ->acceptJson()
                ->timeout(15)
                ->get("{$baseUrl}/checkout_sessions/{$sessionId}")
                ->throw();
        } catch (RequestException) {
            return ['paid' => false, 'payment_id' => null, 'amount_centavos' => null];
        }

        $attributes = $response->json('data.attributes', []);
        $payments = is_array($attributes['payments'] ?? null) ? $attributes['payments'] : [];
        $firstPayment = $payments[0] ?? null;

        $paymentStatus = $attributes['payment_intent']['attributes']['status']
            ?? ($firstPayment['attributes']['status'] ?? null);

        $isPaid = ($attributes['payment_status'] ?? null) === 'paid'
            || in_array($paymentStatus, ['paid', 'succeeded'], true);

        return [
            'paid' => $isPaid,
            'payment_id' => is_array($firstPayment) ? ($firstPayment['id'] ?? $sessionId) : $sessionId,
            'amount_centavos' => isset($firstPayment['attributes']['amount'])
                ? (int) $firstPayment['attributes']['amount']
                : null,
        ];
    }

    /**
     * Verify PayMongo's `Paymongo-Signature` HMAC-SHA256 header.
     */
    public function verifyWebhookSignature(string $rawPayload, ?string $signatureHeader, int $toleranceSeconds = 300): bool
    {
        $webhookSecret = config('services.paymongo.webhook_secret');

        if (! is_string($webhookSecret) || $webhookSecret === '' || ! is_string($signatureHeader) || $signatureHeader === '') {
            return false;
        }

        $parts = [];
        foreach (explode(',', $signatureHeader) as $segment) {
            $pair = explode('=', trim($segment), 2);
            if (count($pair) === 2) {
                $parts[$pair[0]] = $pair[1];
            }
        }

        $timestamp = $parts['t'] ?? null;

        if ($timestamp === null || ! ctype_digit($timestamp)) {
            return false;
        }

        if (abs(time() - (int) $timestamp) > $toleranceSeconds) {
            return false;
        }

        $expected = hash_hmac('sha256', "{$timestamp}.{$rawPayload}", $webhookSecret);
        $secretKey = (string) config('services.paymongo.secret_key', '');

        $candidate = match (true) {
            str_starts_with($secretKey, 'sk_live_') => $parts['li'] ?? '',
            str_starts_with($secretKey, 'sk_test_') => $parts['te'] ?? '',
            default => filled($parts['li'] ?? null) ? (string) $parts['li'] : (string) ($parts['te'] ?? ''),
        };

        return $candidate !== '' && hash_equals($expected, $candidate);
    }

    /**
     * @return list<string>
     */
    public function mapPaymentMethodTypes(PaymentMethod $method): array
    {
        return match ($method) {
            PaymentMethod::Gcash => ['gcash'],
            PaymentMethod::Maya => ['paymaya'],
            PaymentMethod::Card => ['card'],
            PaymentMethod::BankTransfer => ['qrph', 'dob'],
        };
    }

    /**
     * @return list<array{value: string, label: string, description: string}>
     */
    public function paymentMethodOptions(): array
    {
        if ($this->isQrManualMode()) {
            $setting = PaymentSetting::current();
            $label = filled($setting->qr_label)
                ? (string) $setting->qr_label
                : 'Bank / E-Wallet QR Payment';
            $description = filled($setting->qr_instructions)
                ? (string) $setting->qr_instructions
                : 'Click Complete Registration to view our QR code, send your payment, and wait for admin validation.';

            return [
                [
                    'value' => PaymentMethod::BankTransfer->value,
                    'label' => $label,
                    'description' => $description,
                ],
            ];
        }

        return [
            [
                'value' => PaymentMethod::Gcash->value,
                'label' => 'GCash',
                'description' => 'Pay securely via PayMongo GCash',
            ],
            [
                'value' => PaymentMethod::Maya->value,
                'label' => 'Maya',
                'description' => 'Pay securely via PayMongo Maya',
            ],
            [
                'value' => PaymentMethod::BankTransfer->value,
                'label' => 'QR Ph / Online Banking',
                'description' => 'Pay via PayMongo QR Ph or Direct Online Banking',
            ],
            [
                'value' => PaymentMethod::Card->value,
                'label' => 'Credit / Debit Card',
                'description' => 'Visa or Mastercard via PayMongo',
            ],
        ];
    }

    /**
     * Build payment instructions or gateway payload for an order.
     *
     * @return array{reference_number: string, amount: string, currency: string, payment_method: string, instructions: string}
     */
    public function buildPaymentInstructions(Order $order): array
    {
        if ($this->isQrManualMode()) {
            $setting = PaymentSetting::current();
            $instructions = filled($setting->qr_instructions)
                ? (string) $setting->qr_instructions
                : 'Scan the QR code below to send your payment, include your order reference number if possible, and wait for our admin team to validate your payment.';

            return [
                'reference_number' => $order->reference_number,
                'amount' => $order->amount,
                'currency' => $order->currency,
                'payment_method' => $order->payment_method->value,
                'instructions' => $instructions,
            ];
        }

        $instructions = match ($order->payment_method) {
            PaymentMethod::Gcash => 'You will be redirected to PayMongo to complete your GCash payment securely.',
            PaymentMethod::Maya => 'You will be redirected to PayMongo to complete your Maya payment securely.',
            PaymentMethod::BankTransfer => 'You will be redirected to PayMongo to pay via QR Ph or Online Banking.',
            PaymentMethod::Card => 'You will be redirected to PayMongo to authorize your credit or debit card securely.',
        };

        return [
            'reference_number' => $order->reference_number,
            'amount' => $order->amount,
            'currency' => $order->currency,
            'payment_method' => $order->payment_method->value,
            'instructions' => $instructions,
        ];
    }
}
