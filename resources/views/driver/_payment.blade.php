@php use App\Support\Money; @endphp
{{-- After the trip: one amount, one tap. --}}
<div class="card panel-card pay-card mb-3" x-data="{ other: {{ $errors->has('amount') ? 'true' : 'false' }} }">
    <div class="card-body text-center">
        <div class="fw-semibold text-muted-2">{{ __('Take from customer') }}</div>
        <div class="pay-amount">{{ Money::format($balance, fmod((float) $balance, 1) ? 2 : 0) }}</div>
        @if ((float) $booking->amount_paid > 0)<div class="small text-muted-2">{{ __('Fare :f − already paid :p', ['f' => Money::format($booking->final_total, 0), 'p' => Money::format($booking->amount_paid, 0)]) }}</div>@endif
        @if ($qr)
            <img src="{{ $qr }}" alt="{{ __('UPI QR code') }}" class="pay-qr" width="220" height="220">
            <div class="small text-muted-2">{{ __('Show this to the customer: GPay, PhonePe, Paytm') }}</div>
        @endif
        @error('payment')<div class="alert alert-danger small mt-3 mb-0">{{ $message }}</div>@enderror
        <div class="fw-bold mt-3 mb-2">{{ __('How did you get the money?') }}</div>
        <form method="POST" action="{{ route('driver.trips.collect', $trip) }}" data-loading>@csrf
            <template x-if="other">
                <div class="mb-3 text-start">
                    <label class="form-label" for="amount">{{ __('How many rupees did you get?') }}</label>
                    <input id="amount" name="amount" type="number" min="1" max="{{ (float) $balance }}" step="0.01" inputmode="decimal" class="form-control form-control-lg text-center fw-bold @error('amount') is-invalid @enderror" value="{{ old('amount') }}" required>
                    @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </template>
            <div class="pay-choices">
                <button name="method" value="cash" class="btn btn-success"><x-icon name="cash-stack" />{{ __('Got cash') }}</button>
                <button name="method" value="upi" class="btn btn-primary"><x-icon name="phone" />{{ __('Got UPI') }}</button>
            </div>
        </form>
        <div class="d-flex justify-content-between mt-3">
            <button type="button" class="btn btn-link btn-sm px-0" @click="other = !other">{{ __('Got a smaller amount') }}</button>
            @unless ($trip->payment_skipped_at)
                <form method="POST" action="{{ route('driver.trips.collect', $trip) }}">@csrf<button name="method" value="none" class="btn btn-link btn-sm px-0 text-danger">{{ __('Did not get money') }}</button></form>
            @endunless
        </div>
        @if ($trip->payment_skipped_at)<div class="alert alert-warning small mt-3 mb-0">{{ __('You said the money was not received. Your office will take it. If you get it now, tap above.') }}</div>@endif
    </div>
</div>
