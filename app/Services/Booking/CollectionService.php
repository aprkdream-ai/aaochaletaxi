<?php

namespace App\Services\Booking;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Driver;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Finance\DriverCashService;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * One-tap money collection. Customers pay the taxi business directly (cash to the driver or its own UPI ID);
 * the platform never holds booking money.
 */
class CollectionService
{
    /** A driver may take back a wrong tap for this long; afterwards the office corrects it. */
    public const UNDO_MINUTES = 30;

    public function __construct(private BookingService $bookings, private DriverCashService $cash, private AuditLogger $audit) {}

    /** What the customer should pay now: the balance after the trip, or the advance the business asks for before it. */
    public static function due(Booking $booking, Tenant $tenant): ?string
    {
        if ($booking->status === BookingStatus::Completed) {
            return (float) $booking->balance() > 0 ? $booking->balance() : null;
        }
        $percent = max(0, min(100, (int) ($tenant->settings['online_advance_percent'] ?? 0)));
        if ($percent === 0 || ! $booking->quoted_total || ! in_array($booking->status, [BookingStatus::Quoted, BookingStatus::Confirmed, BookingStatus::Assigned], true)) {
            return null;
        }
        $due = Money::sub(Money::percent((string) $booking->quoted_total, (string) $percent), (string) $booking->amount_paid);

        return (float) $due >= 1 ? number_format(ceil((float) $due), 2, '.', '') : null;
    }

    /** Money received for a finished trip. Without an amount the whole balance is taken; a second tap finds nothing left to take. */
    public function collect(Booking $booking, string $method, ?string $amount, User $user, ?Driver $driver = null): Payment
    {
        return DB::transaction(function () use ($booking, $method, $amount, $user, $driver) {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            if ($locked->status !== BookingStatus::Completed) {
                throw ValidationException::withMessages(['payment' => __('Complete the trip first.')]);
            }
            $balance = $locked->balance();
            if ((float) $balance <= 0) {
                throw ValidationException::withMessages(['payment' => __('The full payment has already been received.')]);
            }
            $amount = $amount !== null ? number_format((float) $amount, 2, '.', '') : $balance;
            if (bccomp($amount, $balance, 2) === 1) {
                throw ValidationException::withMessages(['amount' => __('Only :a is left to take.', ['a' => Money::format($balance)])]);
            }
            $payment = $this->bookings->recordPayment($locked, 'balance', $amount, $method, null, $user, null, $driver);
            $locked->trip?->forceFill(['payment_skipped_at' => null])->save();
            $booking->setRawAttributes($locked->getAttributes(), true);

            return $payment;
        });
    }

    /** Cancels a wrong entry with a counter-entry (payments are append-only). */
    public function undo(Payment $payment, User $user): Payment
    {
        return DB::transaction(function () use ($payment, $user) {
            $booking = Booking::query()->lockForUpdate()->findOrFail($payment->booking_id);
            if ((float) $payment->amount <= 0 || $payment->method === 'razorpay' || Payment::query()->where('reversal_of', $payment->id)->exists()) {
                throw ValidationException::withMessages(['payment' => __('This entry cannot be undone.')]);
            }
            if ($payment->collected_by_driver_id && $payment->method === 'cash') {
                $driver = Driver::withTrashed()->lockForUpdate()->findOrFail($payment->collected_by_driver_id);
                if (bccomp($this->cash->inHand($driver), (string) $payment->amount, 2) === -1) {
                    throw ValidationException::withMessages(['payment' => __('This cash has already been handed over to the office, so it cannot be undone.')]);
                }
            }

            return $this->bookings->reversePayment($booking, $payment, $user);
        });
    }

    /** The customer says the UPI payment is done. Nothing is booked until the business sees the money in its own bank. */
    public function claim(Booking $booking, Tenant $tenant): bool
    {
        return DB::transaction(function () use ($booking, $tenant) {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            $due = self::due($locked, $tenant);
            if ($due === null || $locked->payment_claimed_at) {
                return false;
            }
            $locked->forceFill(['payment_claimed_at' => now(), 'payment_claim_amount' => $due])->save();
            $this->audit->log('booking.payment_claimed', $locked, [], ['amount' => $due]);

            return true;
        });
    }

    /** The business checked its bank app: yes = book the money (and confirm a quoted booking), no = clear the claim. */
    public function answerClaim(Booking $booking, bool $received, User $user): void
    {
        DB::transaction(function () use ($booking, $received, $user) {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            if (! $locked->payment_claimed_at) {
                throw ValidationException::withMessages(['payment' => __('This payment has already been checked.')]);
            }
            if (! $received) {
                $locked->forceFill(['payment_claimed_at' => null, 'payment_claim_amount' => null])->save();
                $this->audit->log('booking.payment_claim_rejected', $locked);

                return;
            }
            $completed = $locked->status === BookingStatus::Completed;
            $this->bookings->recordPayment($locked, $completed ? 'balance' : 'advance', (string) $locked->payment_claim_amount, 'upi', null, $user, __('Customer paid by UPI'));
            if ($locked->status === BookingStatus::Quoted) {
                $this->bookings->confirm($locked, $user);
            }
        });
        $booking->refresh();
    }
}
