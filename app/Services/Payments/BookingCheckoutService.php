<?php

namespace App\Services\Payments;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\PaymentOrder;
use App\Models\Tenant;
use App\Services\AuditLogger;
use App\Services\Booking\BookingService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Booking payments no longer go through the platform (customers pay the business directly, see CollectionService).
 * This only finishes orders that were started before that change and are confirmed late by the Razorpay webhook.
 */
class BookingCheckoutService
{
    public function __construct(private BookingService $bookings, private TenantContext $context, private AuditLogger $audit) {}

    public function fulfil(string $gatewayOrderId, string $gatewayPaymentId, string $via, ?int $paidAmountPaise = null): bool
    {
        return DB::transaction(function () use ($gatewayOrderId, $gatewayPaymentId, $via, $paidAmountPaise) {
            $order = PaymentOrder::withoutGlobalScopes()->where('gateway_order_id', $gatewayOrderId)->lockForUpdate()->first();
            if (! $order || $order->status === 'paid') {
                return false;
            }
            if ($paidAmountPaise !== null && $paidAmountPaise !== $order->amountInPaise()) {
                $order->forceFill(['status' => 'failed', 'failure_reason' => "Amount mismatch: {$paidAmountPaise}"])->save();
                Log::error('Razorpay booking amount mismatch', ['order' => $gatewayOrderId]);

                return false;
            }

            $tenant = Tenant::findOrFail($order->tenant_id);
            $this->context->runAs($tenant, function () use ($order, $gatewayPaymentId, $via) {
                $booking = Booking::query()->findOrFail($order->booking_id);
                $this->bookings->recordPayment($booking, 'advance', $order->total, 'razorpay', $gatewayPaymentId, null, __('Paid online (:mode) — collected by AaoChaleTaxi, settled to operator', ['mode' => $order->gateway_mode]));
                if ($booking->status === BookingStatus::Quoted) {
                    $this->bookings->confirm($booking->refresh(), null);
                }
                $order->forceFill(['status' => 'paid', 'gateway_payment_id' => $gatewayPaymentId, 'fulfilled_via' => $via, 'paid_at' => now()])->save();
                $this->audit->log('payment.booking_online', $booking, [], ['amount' => $order->total, 'via' => $via], $booking->tenant_id);
            });

            return true;
        });
    }
}
