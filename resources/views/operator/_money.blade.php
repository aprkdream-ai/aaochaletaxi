@php use App\Support\Money; @endphp
{{-- Money that needs one tap: UPI to check, fares to collect, cash with drivers. --}}
<div class="card panel-card mb-3">
    <div class="card-header"><span class="d-flex align-items-center gap-2"><x-icon name="cash-stack" class="text-warning" />{{ __('Money to collect') }}</span>@if ($money && $money['unpaid_count'] > 5)<a href="{{ route('operator.bookings.index', ['view' => 'unpaid']) }}" class="small fw-semibold">{{ __('View all') }} ({{ $money['unpaid_count'] }})</a>@endif</div>
    <div class="list-group list-group-flush list-modern">
        @foreach ($money['claims'] ?? [] as $b)
            <a href="{{ route('operator.bookings.show', $b) }}" class="list-group-item list-group-item-action d-flex align-items-center gap-3">
                <span class="stat-ico tone-success"><x-icon name="phone" /></span>
                <span class="me-auto min-w-0"><b class="d-block text-truncate">{{ $b->customer_name }}</b><span class="small text-muted-2">{{ __('Says UPI is paid. Check your bank app.') }}</span></span><b>{{ Money::format($b->payment_claim_amount, 0) }}</b></a>
        @endforeach
        @foreach ($money['unpaid'] ?? [] as $b)
            <a href="{{ route('operator.bookings.show', $b) }}" class="list-group-item list-group-item-action d-flex align-items-center gap-3">
                <span class="stat-ico tone-warning"><x-icon name="hourglass-split" /></span>
                <span class="me-auto min-w-0"><b class="d-block text-truncate">{{ $b->customer_name }}</b><span class="small text-muted-2">{{ __('Trip done, payment left') }} · {{ $b->pickup_at->translatedFormat('d M') }}</span></span><b>{{ Money::format($b->balance(), 0) }}</b></a>
        @endforeach
        @foreach ($holders as $h)
            <div class="list-group-item d-flex align-items-center gap-3">
                <span class="stat-ico tone-info"><x-icon name="wallet2" /></span>
                <span class="me-auto min-w-0"><b class="d-block text-truncate">{{ $h->driver->name }}</b><span class="small text-muted-2">{{ __('Has :a cash', ['a' => Money::format($h->amount, 0)]) }}</span></span>
                <form method="POST" action="{{ route('operator.payouts.cash', $h->driver->id) }}" data-confirm="{{ __('Did :name give you :a?', ['name' => $h->driver->name, 'a' => Money::format($h->amount, 0)]) }}" data-confirm-tone="primary">@csrf<input type="hidden" name="amount" value="{{ $h->amount }}"><button class="btn btn-sm btn-success text-nowrap">{{ __('I got it') }}</button></form>
            </div>
        @endforeach
    </div>
</div>
