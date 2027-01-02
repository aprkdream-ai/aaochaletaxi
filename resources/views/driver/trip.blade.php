@php
    use App\Enums\BookingStatus;
    use App\Support\Money;
    $s = $booking->status;
    $phone = preg_replace('/\D/', '', (string) $booking->customer_phone);
    $phone = strlen($phone) === 10 ? '91'.$phone : $phone;
@endphp
<x-layouts.driver :title="$booking->booking_number" :back="route('driver.home')">
    @php
        $done = $s === BookingStatus::Completed;
        $at = ['assigned' => 0, 'started' => 1, 'completed' => $balance ? 2 : 3][$s->value] ?? 0;
        $next = match (true) {
            $s === BookingStatus::Assigned => [__('Go to the customer'), __('When you meet, ask for the OTP and start the trip.')],
            $s === BookingStatus::Started => [__('Drop the customer'), __('When you reach, press the “Complete trip” button below.')],
            default => null,
        };
    @endphp
    <div class="trip-steps mb-3" role="img" aria-label="{{ __('Step :n of 3', ['n' => min($at + 1, 3)]) }}">
        @foreach ([['person', __('Pick up')], ['car-front', __('Trip')], ['cash-stack', __('Payment')]] as $i => [$icon, $label])
            <div @class(['done' => $i < $at, 'now' => $i === $at])><span><x-icon :name="$i < $at ? 'check-lg' : $icon" /></span>{{ $label }}</div>
        @endforeach
    </div>
    @if ($next)<div class="driver-next mb-3"><div class="small">{{ __('Now do this') }}</div><div class="fs-5 fw-bold">{{ $next[0] }}</div><div class="small">{{ $next[1] }}</div></div>@endif

    @if ($balance)
        @include('driver._payment')
    @elseif ($done)
        @include('driver._paid')
    @endif
    @if ($last)
        <form method="POST" action="{{ route('driver.trips.collect.undo', $trip) }}" class="card panel-card mb-3">@csrf
            <div class="card-body py-2 d-flex align-items-center gap-2"><x-icon name="check-circle-fill" class="text-success" /><span class="me-auto">{{ $last->method === 'cash' ? __('Cash :a received', ['a' => Money::format($last->amount, 0)]) : __('UPI :a received', ['a' => Money::format($last->amount, 0)]) }}</span><button class="btn btn-sm btn-light border">{{ __('Tapped by mistake? Change') }}</button></div>
        </form>
    @endif

    <div class="card panel-card mb-3">
        <div class="card-body">
            <div class="d-flex align-items-center gap-2 mb-2">
                <x-status-badge :status="$s" />
                <span class="small text-muted-2">{{ $booking->type->label() }} · {{ __($booking->category?->name ?? '') }}</span>
            </div>
            <div class="fs-5 fw-bold">{{ $trip->start_at->translatedFormat('D, d M · h:i A') }}</div>
            @if ($booking->return_at)<div class="small text-muted-2">{{ __('Return: :d', ['d' => $booking->return_at->translatedFormat('d M, h:i A')]) }}</div>@endif
            <div class="route-line mt-3">
                <div><x-icon name="circle-fill" class="text-success" /><span>{{ $booking->pickup_address }}</span></div>
                @foreach ($booking->stops as $stop)<div><x-icon name="record-circle" class="text-muted-2" /><span>{{ $stop->address }}</span></div>@endforeach
                @if ($booking->drop_address)<div><x-icon name="geo-alt-fill" class="text-danger" /><span>{{ $booking->drop_address }}</span></div>@endif
            </div>
            @if ($booking->notes)<div class="alert alert-light border small mt-3 mb-0"><x-icon name="info-circle" /> {{ $booking->notes }}</div>@endif
        </div>
        @if ($s !== BookingStatus::Completed)
            <div class="trip-actions p-3 pt-0">
                <a href="tel:+{{ $phone }}" class="btn btn-light border"><x-icon name="telephone-fill" /><span class="d-block small">{{ __('Call') }}</span></a>
                <a href="https://wa.me/{{ $phone }}" target="_blank" rel="noopener" class="btn btn-light border"><x-icon name="whatsapp" class="text-success" /><span class="d-block small">WhatsApp</span></a>
                <a href="{{ $mapsUrl }}" target="_blank" rel="noopener" class="btn btn-primary"><x-icon name="sign-turn-right-fill" /><span class="d-block small">{{ __('Navigate') }}</span></a>
            </div>
        @endif
    </div>

    @if ($s === BookingStatus::Assigned)
        <form method="POST" action="{{ route('driver.trips.start', $trip) }}" class="card panel-card mb-3">@csrf
            <div class="card-body">
                <div class="fw-bold mb-3">{{ __('Ask the customer for the 4-digit OTP sent to their phone.') }}</div>
                <label class="form-label small" for="otp">{{ __('Customer OTP') }}</label>
                <input id="otp" name="otp" class="form-control form-control-lg otp-input text-center mb-3 @error('otp') is-invalid @enderror" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" autocomplete="one-time-code" required value="{{ old('otp') }}">
                @error('otp')<div class="invalid-feedback d-block mb-2">{{ $message }}</div>@enderror
                @if ($meter)
                <label class="form-label small" for="start_km">{{ __('Car meter reading now (km)') }}</label>
                <input id="start_km" name="start_km" type="number" min="0" inputmode="numeric" class="form-control form-control-lg @error('start_km') is-invalid @enderror" required value="{{ old('start_km') }}">
                @error('start_km')<div class="invalid-feedback">{{ $message }}</div>@enderror
                @endif
                <button class="btn btn-success btn-lg w-100 mt-3"><x-icon name="play-fill" />{{ __('Start trip') }}</button>
            </div>
        </form>
    @elseif ($s === BookingStatus::Started)
        <div class="small text-muted-2 mb-2 d-flex align-items-center gap-2" x-data="tripTracker(@js(route('driver.trips.location', $trip)))" x-init="start()">
            <x-icon name="broadcast" /><span x-text="status">{{ __('Sharing live location with your operator during this trip.') }}</span>
        </div>
        <form method="POST" action="{{ route('driver.trips.complete', $trip) }}" class="card panel-card mb-3" data-confirm="{{ __('Has the trip finished?') }}" data-confirm-tone="primary" x-data="{ km: @js(old('end_km', '')), more: {{ $errors->hasAny(['tolls', 'parking', 'state_tax', 'waiting_min']) ? 'true' : 'false' }} }">@csrf
            <div class="card-body">
                @if ($meter && $trip->start_km !== null)
                <label class="form-label fw-bold" for="end_km">{{ __('Car meter reading now (km)') }}</label>
                <input x-model="km" id="end_km" name="end_km" type="number" min="{{ $trip->start_km }}" inputmode="numeric" class="form-control form-control-lg @error('end_km') is-invalid @enderror" required value="{{ old('end_km') }}">
                <div class="form-text">{{ __('Started at :n km', ['n' => number_format($trip->start_km)]) }}<b x-show="km > {{ (int) $trip->start_km }}" x-cloak> · {{ __('Driven') }}: <span x-text="km - {{ (int) $trip->start_km }}"></span> {{ __('km') }}</b></div>
                @error('end_km')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                @endif
                <button type="button" class="btn btn-link px-0 small" @click="more = !more"><x-icon name="plus-circle" />{{ __('Paid toll or parking? Add it') }}</button>
                <template x-if="more">
                    <div class="row g-2">
                        <div class="col-6"><x-input name="tolls" type="number" step="0.01" min="0" :label="__('Tolls (₹)')" inputmode="decimal" /></div>
                        <div class="col-6"><x-input name="parking" type="number" step="0.01" min="0" :label="__('Parking (₹)')" inputmode="decimal" /></div>
                        <div class="col-6"><x-input name="state_tax" type="number" step="0.01" min="0" :label="__('State tax (₹)')" inputmode="decimal" /></div>
                        <div class="col-6"><x-input name="waiting_min" type="number" min="0" :label="__('Waiting (min)')" inputmode="numeric" /></div>
                    </div>
                </template>
                <button class="btn btn-success btn-lg w-100 mt-3"><x-icon name="flag-fill" />{{ __('Complete trip') }}</button>
            </div>
        </form>
    @endif

    <div class="card panel-card mb-3">
        <div class="list-group list-group-flush list-modern small">
            <div class="list-group-item d-flex justify-content-between"><span class="text-muted-2">{{ __('Customer') }}</span><span class="fw-semibold">{{ $booking->customer_name }}</span></div>
            <div class="list-group-item d-flex justify-content-between"><span class="text-muted-2">{{ __('Passengers') }}</span><span>{{ $booking->passengers ?: '—' }}</span></div>
            <div class="list-group-item d-flex justify-content-between"><span class="text-muted-2">{{ __('Vehicle') }}</span><span>{{ $trip->vehicle?->displayRegistration() }} · {{ $trip->vehicle?->make }} {{ $trip->vehicle?->model }}</span></div>
            @if ($booking->distance_km)<div class="list-group-item d-flex justify-content-between"><span class="text-muted-2">{{ __('Estimated distance') }}</span><span>{{ $booking->distance_km }} {{ __('km') }}</span></div>@endif
            @if ($trip->started_at)<div class="list-group-item d-flex justify-content-between"><span class="text-muted-2">{{ __('Started') }}</span><span>{{ $trip->started_at->translatedFormat('d M, h:i A') }}@if ($trip->start_km !== null) · {{ number_format($trip->start_km) }} {{ __('km') }} @endif</span></div>@endif
            @if ($trip->completed_at)<div class="list-group-item d-flex justify-content-between"><span class="text-muted-2">{{ __('Completed') }}</span><span>{{ $trip->completed_at->translatedFormat('d M, h:i A') }}@if ($trip->end_km !== null) · {{ number_format($trip->end_km) }} {{ __('km') }} @endif</span></div>@endif
            @if ($s === BookingStatus::Completed)
                <div class="list-group-item d-flex justify-content-between"><span class="text-muted-2">{{ __('Final fare') }}</span><span class="fw-bold">{{ Money::format($booking->final_total, 0) }}</span></div>
            @endif
        </div>
    </div>
</x-layouts.driver>
