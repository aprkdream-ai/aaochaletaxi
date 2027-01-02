@php use App\Support\ContractOptions; $count = $rows->flatten(1)->count(); @endphp
<x-layouts.panel :title="__('Daily attendance')" panel="operator">
    <x-page-header :title="__('Daily attendance')" :subtitle="__('What drivers fill on the phone shows here. Fill the rest yourself.')"><a href="{{ route('operator.contracts.index') }}" class="btn btn-light"><x-icon name="building-check" />{{ __('Contracts') }}</a></x-page-header>
    <div class="d-flex align-items-center justify-content-center gap-2 mb-3">
        <a href="{{ route('operator.attendance.index', ['date' => $day->copy()->subDay()->toDateString()]) }}" class="btn btn-light border" aria-label="{{ __('Previous day') }}"><x-icon name="chevron-left" /></a>
        <form method="GET"><input type="date" name="date" value="{{ $day->toDateString() }}" max="{{ today()->toDateString() }}" class="form-control fw-bold text-center" onchange="this.form.submit()" aria-label="{{ __('Date') }}"></form>
        <a @if (! $day->isToday()) href="{{ route('operator.attendance.index', ['date' => $day->copy()->addDay()->toDateString()]) }}" @endif @class(['btn btn-light border', 'disabled' => $day->isToday()]) aria-label="{{ __('Next day') }}"><x-icon name="chevron-right" /></a>
    </div>
    @if (! $count)
        <div class="card panel-card"><x-empty-state icon="calendar-check" :title="__('No contract vehicle on this day')" :text="__('Write a contract first. Its vehicles will show here every day.')"><a href="{{ route('operator.contracts.create') }}" class="btn btn-primary mt-3">{{ __('New contract') }}</a></x-empty-state></div>
    @else
    @php $state = $rows->flatten(1)->mapWithKeys(fn ($r) => [$r->id => old("logs.{$r->id}.status", $logs->get($r->id)?->status ?? '')]); @endphp
    <form method="POST" action="{{ route('operator.attendance.store') }}" data-loading novalidate x-data="{ s: @js((object) $state->all()), all() { for (const k in this.s) if (! this.s[k]) this.s[k] = 'worked'; } }">@csrf
        <input type="hidden" name="date" value="{{ $day->toDateString() }}">
        <div class="d-flex justify-content-between align-items-center mb-2"><span class="small text-muted-2">{{ __(':a of :b filled', ['a' => $logs->count(), 'b' => $count]) }}</span>@if ($logs->count() < $count)<button type="button" class="btn btn-sm btn-light border" @click="all()"><x-icon name="check2-all" />{{ __('Mark the rest as worked') }}</button>@endif</div>
        @foreach ($rows as $contractId => $list)
            @php $locked = in_array($contractId, $billed); @endphp
            <div class="card panel-card mb-3"><div class="card-header"><span class="text-truncate">{{ $list->first()->contract->company->name }}@if ($list->first()->contract->site) · {{ $list->first()->contract->site }}@endif</span>@if ($locked)<span class="badge-soft muted"><x-icon name="lock" /> {{ __('Bill made') }}</span>@endif</div>
                <div class="list-group list-group-flush list-modern">
                    @foreach ($list as $r)
                        @php $log = $logs->get($r->id); $p = "logs.{$r->id}"; $n = "logs[{$r->id}]"; $start = old("$p.meter_start", $log?->meter_start ?? ($last[$r->id] ?? null)); @endphp
                        <fieldset class="list-group-item" @disabled($locked)>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="me-auto"><b class="d-block">{{ $r->vehicle->displayRegistration() }}</b><span class="small text-muted-2">{{ $r->driver?->name ?? __('No driver') }}@if ($log?->photo_path) · <a href="{{ route('operator.attendance.photo', $log) }}" target="_blank" rel="noopener">{{ __('Photo of log sheet') }}</a>@endif</span></span>
                                <div class="day-pick" role="radiogroup" aria-label="{{ $r->vehicle->displayRegistration() }}">
                                    @foreach (ContractOptions::statuses() as $k => $l)<label class="day-{{ $k }}" :class="{ on: s[{{ $r->id }}] === '{{ $k }}' }"><input type="radio" class="visually-hidden" name="{{ $n }}[status]" value="{{ $k }}" x-model="s[{{ $r->id }}]">{{ $l }}</label>@endforeach
                                </div>
                            </div>
                            <div class="row g-2 mt-1" x-show="s[{{ $r->id }}]" x-cloak>
                                @if ($r->needs() === 'meter')
                                    <div class="col-6 col-md-3" x-show="s[{{ $r->id }}] === 'worked'"><label class="form-label small mb-1" for="ms{{ $r->id }}">{{ __('Morning reading') }} ({{ $r->unitLabel() }})</label><input type="number" step="0.1" min="0" inputmode="decimal" id="ms{{ $r->id }}" name="{{ $n }}[meter_start]" value="{{ $start !== null ? (float) $start : '' }}" @class(['form-control form-control-sm', 'is-invalid' => $errors->has("$p.meter_start")])></div>
                                    <div class="col-6 col-md-3" x-show="s[{{ $r->id }}] === 'worked'"><label class="form-label small mb-1" for="me{{ $r->id }}">{{ __('Evening reading') }}</label><input type="number" step="0.1" min="0" inputmode="decimal" id="me{{ $r->id }}" name="{{ $n }}[meter_end]" value="{{ old("$p.meter_end", $log?->meter_end !== null ? (float) $log->meter_end : '') }}" @class(['form-control form-control-sm', 'is-invalid' => $errors->has("$p.meter_end")])></div>
                                @elseif ($r->needs() === 'quantity')
                                    <div class="col-6 col-md-3" x-show="s[{{ $r->id }}] === 'worked'"><label class="form-label small mb-1" for="q{{ $r->id }}">{{ $r->rate_type === 'ton' ? __('How many tons?') : __('How many trips?') }}</label><input type="number" step="0.01" min="0" inputmode="decimal" id="q{{ $r->id }}" name="{{ $n }}[quantity]" value="{{ old("$p.quantity", $log?->quantity !== null ? (float) $log->quantity : '') }}" @class(['form-control form-control-sm', 'is-invalid' => $errors->has("$p.quantity")])></div>
                                @endif
                                <div class="col-12 col-md-6"><label class="form-label small mb-1" for="rm{{ $r->id }}">{{ __('Note (optional)') }}</label><input id="rm{{ $r->id }}" name="{{ $n }}[remarks]" value="{{ old("$p.remarks", $log?->remarks) }}" maxlength="200" class="form-control form-control-sm"></div>
                            </div>
                            @foreach ($errors->get("$p.*") as $messages)@foreach ((array) $messages as $m)<div class="small text-danger mt-1">{{ $m }}</div>@endforeach @endforeach
                        </fieldset>
                    @endforeach
                </div></div>
        @endforeach
        <button class="btn btn-primary btn-lg w-100"><x-icon name="check2-circle" />{{ __('Save attendance') }}</button>
    </form>
    @endif
</x-layouts.panel>
