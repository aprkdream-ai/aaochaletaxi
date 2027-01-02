<x-layouts.driver :title="__('My trips')">
    <div class="d-flex align-items-center gap-3 mb-3">
        <span class="avatar" style="width:3rem;height:3rem">{{ mb_strtoupper(mb_substr($driver->name, 0, 1)) }}</span>
        <div class="min-w-0 me-auto"><h1 class="h5 mb-0 text-truncate">{{ __('Hi, :name', ['name' => \Illuminate\Support\Str::before($driver->name.' ', ' ')]) }}</h1><div class="small text-muted-2 text-truncate">{{ auth()->user()->tenant->name }}</div></div>
        <form method="POST" action="{{ route('driver.availability') }}">@csrf
            <button class="duty-toggle {{ $driver->is_available ? 'on' : '' }}" aria-pressed="{{ $driver->is_available ? 'true' : 'false' }}">
                <x-icon name="power" />{{ $driver->is_available ? __('On duty') : __('Off duty') }}
            </button>
        </form>
    </div>

    @foreach ($toCollect as $trip)
        <a href="{{ route('driver.trips.show', $trip) }}" class="driver-next d-flex align-items-center gap-3 mb-3 text-decoration-none">
            <x-icon name="cash-stack" class="fs-3" />
            <span class="me-auto min-w-0"><span class="d-block fs-5 fw-bold">{{ __('Take :a', ['a' => \App\Support\Money::format($trip->booking->balance(), 0)]) }}</span><span class="d-block small text-truncate">{{ $trip->booking->customer_name }} · {{ __('Tap when you get it') }}</span></span>
            <x-icon name="chevron-right" />
        </a>
    @endforeach
    @foreach ($dayLogs as $item) @include('driver._day-log', $item) @endforeach
    @if ($active)
        <div class="small fw-bold text-uppercase text-muted-2 mb-2">{{ __('Current trip') }}</div>
        @include('driver._trip-card', ['trip' => $active])
    @endif

    @if ($dayLogs === [] || $today->isNotEmpty() || $active || $completedToday)
    <div class="row g-2 mb-3">
        <div class="col-6"><x-stat-card :label="__('Today’s trips')" :value="$today->count() + ($active ? 1 : 0)" icon="sign-turn-right" color="primary" /></div>
        <div class="col-6"><x-stat-card :label="__('Completed today')" :value="$completedToday" icon="check2-circle" color="success" /></div>
    </div>
    @endif

    @if ((float) $cash > 0)
        <div class="card panel-card mb-3"><div class="card-body py-3 d-flex align-items-center gap-3"><span class="stat-ico tone-warning"><x-icon name="wallet2" /></span><span class="me-auto">{{ __('Customers’ cash with you') }}<span class="d-block small text-muted-2">{{ __('Give it to your office') }}</span></span><b class="fs-5">{{ \App\Support\Money::format($cash, 0) }}</b></div></div>
    @endif
    @if ($overdue->isNotEmpty())
        <div class="small fw-bold text-uppercase text-danger mb-2">{{ __('Pending (past pickup time)') }}</div>
        @foreach ($overdue as $trip) @include('driver._trip-card') @endforeach
    @endif

    @if ($today->isNotEmpty() || $dayLogs === [])<div class="small fw-bold text-uppercase text-muted-2 mb-2">{{ __('Today') }}</div>@endif
    @forelse ($today as $trip)
        @include('driver._trip-card')
    @empty
        @if ($dayLogs === [])
        <div class="card panel-card mb-3"><x-empty-state icon="sign-turn-right" :title="__('No trips today')" :text="__('New trips assigned by your operator will appear here automatically.')" /></div>
        @endif
    @endforelse

    @if ($upcoming->isNotEmpty())
        <div class="small fw-bold text-uppercase text-muted-2 mb-2 mt-3">{{ __('Upcoming') }}</div>
        @foreach ($upcoming as $trip) @include('driver._trip-card') @endforeach
    @endif
</x-layouts.driver>
