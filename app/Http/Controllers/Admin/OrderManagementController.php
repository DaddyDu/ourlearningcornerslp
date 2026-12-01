<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Notifications\PaymentConfirmedNotification;
use App\Services\ActivityLogger;
use App\Services\EnrollmentStateService;
use Illuminate\Http\RedirectResponse;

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

        return back()->with('status', "Order {$order->reference_number} verified and Stage 1 enrollment provisioned.");
    }
}
