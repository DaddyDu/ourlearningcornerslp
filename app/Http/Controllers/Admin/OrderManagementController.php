<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PaymentSetting;
use App\Notifications\PaymentConfirmedNotification;
use App\Services\ActivityLogger;
use App\Services\EnrollmentStateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class OrderManagementController extends Controller
{
    public function verify(Order $order, EnrollmentStateService $enrollmentStateService): RedirectResponse
    {
        $alreadyHadEnrollment = $order->enrollment !== null;
        $enrollment = $enrollmentStateService->provisionFromOrder(
            $order,
            $order->gateway_transaction_id ?? ('manual_'.$order->reference_number),
        );

        if (! $alreadyHadEnrollment) {
            $enrollment->load(['user', 'workshop']);
            $enrollment->user->notify(new PaymentConfirmedNotification($enrollment));
        }

        ActivityLogger::log(
            module: 'orders',
            action: 'verified',
            description: "Verified payment for order {$order->reference_number}",
            subject: $order,
        );

        return back()->with('status', "Order {$order->reference_number} validated and enrollment provisioned.");
    }

    public function updatePaymentControl(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mode' => ['required', 'string', Rule::in([PaymentSetting::MODE_GATEWAY, PaymentSetting::MODE_QR_MANUAL])],
            'qr_label' => ['nullable', 'string', 'max:120'],
            'qr_account_name' => ['nullable', 'string', 'max:120'],
            'qr_account_number' => ['nullable', 'string', 'max:120'],
            'qr_instructions' => ['nullable', 'string', 'max:2000'],
            'qr_image' => ['nullable', 'image', 'max:5120'],
            'remove_qr_image' => ['nullable', 'boolean'],
        ]);

        $setting = PaymentSetting::current();
        $qrImagePath = $setting->qr_image_path;
        $disk = (string) config('filesystems.materials_disk', 'local');

        if ($request->boolean('remove_qr_image') && $qrImagePath !== null) {
            Storage::disk($disk)->delete($qrImagePath);
            if ($disk !== 'local') {
                Storage::disk('local')->delete($qrImagePath);
            }
            $qrImagePath = null;
        }

        if ($request->hasFile('qr_image')) {
            if ($qrImagePath !== null) {
                Storage::disk($disk)->delete($qrImagePath);
                if ($disk !== 'local') {
                    Storage::disk('local')->delete($qrImagePath);
                }
            }

            $qrImagePath = $request->file('qr_image')->store('payment-qr', $disk);
        }

        $setting->update([
            'mode' => $validated['mode'],
            'qr_label' => $validated['qr_label'] ?? null,
            'qr_account_name' => $validated['qr_account_name'] ?? null,
            'qr_account_number' => $validated['qr_account_number'] ?? null,
            'qr_instructions' => $validated['qr_instructions'] ?? null,
            'qr_image_path' => $qrImagePath,
            'updated_by' => $request->user()?->id,
        ]);

        $modeLabel = $setting->isQrManual()
            ? 'Manual QR + Admin Validation'
            : 'Third-Party Payment Gateway (PayMongo)';

        ActivityLogger::log(
            module: 'orders',
            action: 'updated_payment_control',
            description: "Switched payment control mode to {$modeLabel}",
            subject: $setting,
        );

        return back()->with('status', "Payment control updated to {$modeLabel}.");
    }
}
