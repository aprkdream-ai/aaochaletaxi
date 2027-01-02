@php use App\Support\Money; $canManage = auth()->user()->hasPermission('contracts.manage'); @endphp
<x-layouts.panel :title="__('Company contracts')" panel="operator">
    <x-page-header :title="__('Company contracts')" :subtitle="__('Vehicles given to companies: daily attendance, monthly bill and money due')">
        @if ($canManage && $contracts->isNotEmpty())
            <a href="{{ route('operator.attendance.index') }}" class="btn btn-ink"><x-icon name="calendar-check" />{{ __('Fill attendance') }}</a>
            <a href="{{ route('operator.contracts.create') }}" class="btn btn-primary"><x-icon name="plus-lg" />{{ __('New contract') }}</a>
        @endif
    </x-page-header>

    @if ($contracts->isEmpty())
        <div class="card panel-card"><div class="card-body py-5">
            <div class="text-center mb-4"><h2 class="h4">{{ __('Did you give vehicles to a company?') }}</h2><p class="text-muted-2 mb-0">{{ __('Small car or big dumper, it works the same way. Only 3 steps:') }}</p></div>
            <div class="row g-3 text-center mb-4">
                @foreach ([['building-check', __('1. Write the contract once'), __('Company, vehicle and rate.')], ['calendar-check', __('2. Attendance every day'), __('The driver presses one button on the phone: worked, stood idle or broken down.')], ['receipt', __('3. Press “Make bill” at month end'), __('GST bill and log sheet are ready. Money comes straight to your bank.')]] as [$icon, $title, $text])
                    <div class="col-md-4"><span class="stat-ico tone-warning mb-2"><x-icon :name="$icon" /></span><div class="fw-bold">{{ $title }}</div><div class="small text-muted-2">{{ $text }}</div></div>
                @endforeach
            </div>
            @if ($canManage)<div class="text-center"><a href="{{ route('operator.contracts.create') }}" class="btn btn-primary btn-lg"><x-icon name="plus-lg" />{{ __('Write the first contract') }}</a></div>@endif
        </div></div>
    @else
        <div class="row g-3">
            <div class="col-lg-7">
                <div class="card panel-card"><div class="card-header">{{ __('Contracts') }}</div><div class="list-group list-group-flush list-modern">
                    @foreach ($contracts as $c)
                        <a href="{{ route('operator.contracts.show', $c) }}" class="list-group-item list-group-item-action d-flex align-items-center gap-3">
                            <span class="stat-ico tone-{{ $c->isActive() ? 'primary' : 'secondary' }}"><x-icon name="building-check" /></span>
                            <span class="me-auto min-w-0"><b class="d-block text-truncate">{{ $c->company->name }}</b>
                                <span class="small text-muted-2 d-block text-truncate">{{ collect([$c->site, trans_choice('{0} no vehicle|{1} 1 vehicle|[2,*] :n vehicles', $c->vehicles->count(), ['n' => $c->vehicles->count()]), $c->work_order_no])->filter()->join(' · ') }}</span></span>
                            <span class="text-end">@if ($d = $dueByContract[$c->id] ?? null)<b class="d-block">{{ Money::format($d, 0) }}</b><span class="small text-muted-2">{{ __('to come') }}</span>@elseif (! $c->isActive())<span class="badge-soft muted">{{ __('Closed') }}</span>@else<span class="badge-soft ok">{{ __('Running') }}</span>@endif</span>
                            <x-icon name="chevron-right" class="text-muted-2" />
                        </a>
                    @endforeach
                </div>@if ($contracts->hasPages())<div class="card-body border-top">{{ $contracts->links() }}</div>@endif</div>
            </div>
            <div class="col-lg-5">
                <div class="card panel-card"><div class="card-header"><span>{{ __('Money to come from companies') }}</span><b>{{ Money::format($total, 0) }}</b></div>
                    <div class="list-group list-group-flush list-modern">
                        @forelse ($due as $i)
                            <a href="{{ route('operator.contracts.show', $i->contract_id) }}#bills" class="list-group-item list-group-item-action d-flex align-items-center gap-3">
                                <span class="me-auto min-w-0"><b class="d-block text-truncate">{{ $i->contract->company->name }}</b><span class="small text-muted-2">{{ $i->number }} · @if ($late($i))<span class="text-danger">{{ trans_choice('{1} 1 day late|[2,*] :n days late', $late($i), ['n' => $late($i)]) }}</span>@else{{ __('pay by :d', ['d' => $i->due_on?->translatedFormat('d M')]) }}@endif</span></span>
                                <b>{{ Money::format($i->due(), 0) }}</b></a>
                        @empty
                            <x-empty-state icon="check2-circle" :title="__('Nothing is due')" :text="__('Bills you make will show here until the company pays.')" />
                        @endforelse
                    </div>
                    @if ($due->isNotEmpty())<div class="card-body border-top small">@foreach ($ageing as $label => $amount)<div class="d-flex justify-content-between py-1"><span class="text-muted-2">{{ $label }}</span><b>{{ Money::format($amount, 0) }}</b></div>@endforeach</div>@endif
                </div>
            </div>
        </div>
    @endif
</x-layouts.panel>
