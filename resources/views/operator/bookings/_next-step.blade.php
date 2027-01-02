@php
    use App\Enums\BookingStatus;
    use App\Support\Money;
    // One sentence about what happens next, and the one-tap action for it.
    $money = $u->hasPermission('payments.manage');
    $due = (float) $booking->balance() > 0 ? $booking->balance() : null;
    $payText = $trackUrl ? rawurlencode(__('Hello :name, your trip :no is complete. Please pay :amt here: :url', ['name' => $booking->customer_name, 'no' => $booking->booking_number, 'amt' => Money::format($booking->balance(), 0), 'url' => $trackUrl])) : null;
    $tip = match ($s) {
        BookingStatus::Enquiry => __('Write the distance below. The fare is made automatically.'),
        BookingStatus::Quoted => __('Send the fare to the customer. When the customer says yes, press “Mark confirmed”.'),
        BookingStatus::Confirmed => __('Choose a vehicle and driver below and press “Assign”. The driver gets the trip on the phone.'),
        BookingStatus::Assigned => __('Nothing to do. :driver will take the OTP from the customer and start the trip.', ['driver' => $trip?->driver?->name]),
        BookingStatus::Started => __('Trip is running. :driver will finish it on the phone and take the payment.', ['driver' => $trip?->driver?->name]),
        BookingStatus::Completed => $due ? null : __('All done. The full payment has been received. You can make the bill below.'),
        default => null,
    };
@endphp
@if ($booking->payment_claimed_at && $money)
    <div class="card panel-card mb-3 border-warning"><div class="card-body">
        <div class="fs-5 fw-bold">{{ __('Customer says :a is paid by UPI', ['a' => Money::format($booking->payment_claim_amount, 0)]) }}</div>
        <div class="text-muted-2 mb-3">{{ __('Open your bank or UPI app and check. Has the money come?') }}</div>
        <form method="POST" action="{{ route('operator.bookings.payments.claim', $booking) }}" class="d-flex flex-wrap gap-2">@csrf
            <button name="received" value="1" class="btn btn-success"><x-icon name="check2-circle" />{{ __('Yes, money has come') }}</button>
            <button name="received" value="0" class="btn btn-light border">{{ __('No, not yet') }}</button>
        </form>
    </div></div>
@elseif ($s === BookingStatus::Completed && $due && $money)
    <div class="card panel-card mb-3 border-warning"><div class="card-body">
        <div class="fs-5 fw-bold">{{ __(':a is still to come from the customer', ['a' => Money::format($due, 0)]) }}</div>
        <div class="text-muted-2 mb-3">{{ $trip?->payment_skipped_at ? __(':driver did not get the money. Ask the customer.', ['driver' => $trip->driver->name]) : __('Got the money? Tap how it came.') }}</div>
        <div class="d-flex flex-wrap gap-2">
            <form method="POST" action="{{ route('operator.bookings.payments.received', $booking) }}" class="d-flex flex-wrap gap-2">@csrf
                <button name="method" value="cash" class="btn btn-success"><x-icon name="cash-stack" />{{ __('Got cash') }}</button>
                <button name="method" value="upi" class="btn btn-primary"><x-icon name="phone" />{{ __('Got UPI') }}</button>
                <button name="method" value="bank_transfer" class="btn btn-light border"><x-icon name="bank" />{{ __('Got in bank') }}</button>
            </form>
            @if ($payText)<a href="https://wa.me/91{{ $booking->customer_phone }}?text={{ $payText }}" target="_blank" rel="noopener" class="btn btn-light border"><x-icon name="whatsapp" />{{ __('Ask on WhatsApp') }}</a>@endif
        </div>
    </div></div>
@elseif ($tip)
    <div class="next-tip mb-3"><x-icon :name="$s === BookingStatus::Completed ? 'check-circle-fill' : 'arrow-right-circle'" /><div><b>{{ __('What to do now') }}</b><div>{{ $tip }}</div></div></div>
@endif
