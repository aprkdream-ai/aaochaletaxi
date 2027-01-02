@php
    use App\Support\ContractOptions;
    use App\Support\FleetOptions;
    use App\Support\Money;
    $canManage = auth()->user()->hasPermission('contracts.manage');
    $mq = fn ($m) => route('operator.contracts.show', [$contract, 'month' => $m->format('Y-m')]).'#days';
    $gridTo = $month->copy()->endOfMonth();
    $late = fn ($i) => $i->due_on && $i->due_on->lt(today());
@endphp
<x-layouts.panel :title="$contract->company->name" panel="operator">
    <x-page-header :title="$contract->company->name" :subtitle="collect([$contract->site, $contract->work_order_no ? __('Work order').' '.$contract->work_order_no : null])->filter()->join(' · ')">
        <a href="{{ route('operator.contracts.index') }}" class="btn btn-light"><x-icon name="arrow-left" />{{ __('Back') }}</a>
        @if ($canManage)<a href="{{ route('operator.contracts.edit', $contract) }}" class="btn btn-light border"><x-icon name="pencil" />{{ __('Edit') }}</a>@endif
    </x-page-header>
    @foreach (['vehicle', 'vehicle_id', 'rate', 'ends_on', 'starts_on', 'amount', 'invoice', 'payment', 'ifsc', 'account', 'holder', 'bank_name', 'state', 'paid_on', 'reason'] as $f)@error($f)<div class="alert alert-danger rounded-4">{{ $message }}</div>@enderror @endforeach

    {{-- What to do now --}}
    @if ($canManage && $contract->isActive())
        <div class="next-tip align-items-center flex-wrap mb-3"><x-icon name="hand-index-thumb" class="mt-0" />
            @if ($next['ready'])
                <div class="me-auto"><b class="d-block">{{ __('Now make the bill of :a – :b', ['a' => $next['from']->translatedFormat('d M'), 'b' => $next['to']->translatedFormat('d M Y')]) }}</b><span class="small">{{ $next['missing'] ? trans_choice('{1} Attendance of 1 day is not filled.|[2,*] Attendance of :n days is not filled.', $next['missing'], ['n' => $next['missing']]) : __('Attendance is complete.') }}</span></div>
                <a href="{{ route('operator.contracts.bills.create', $contract) }}" class="btn btn-primary"><x-icon name="receipt" />{{ __('Make bill') }}</a>
            @elseif ($missingToday)
                <div class="me-auto"><b class="d-block">{{ trans_choice('{1} Today’s attendance of 1 vehicle is not filled|[2,*] Today’s attendance of :n vehicles is not filled', $missingToday, ['n' => $missingToday]) }}</b><span class="small">{{ __('The driver can fill it on the phone, or fill it here.') }}</span></div>
                <a href="{{ route('operator.attendance.index') }}" class="btn btn-primary"><x-icon name="calendar-check" />{{ __('Fill attendance') }}</a>
            @else
                <div class="me-auto"><b class="d-block">{{ __('All done for today') }}</b><span class="small">{{ __('You can make the next bill on :d.', ['d' => $next['to']->translatedFormat('d M')]) }}</span></div>
            @endif
        </div>
    @elseif (! $contract->isActive())
        <div class="alert alert-warning rounded-4">{{ __('This contract is closed.') }}@if ($next['ready'] && $contract->ends_on?->gte($next['from'])) <a href="{{ route('operator.contracts.bills.create', $contract) }}">{{ __('Make the last bill') }}</a>@endif</div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-4"><x-stat-card :label="__('To come from the company')" :value="Money::format($due, 0)" icon="hourglass-split" :color="(float) $due ? 'warning' : 'success'" /></div>
        <div class="col-6 col-lg-4"><x-stat-card :label="__('Income in :m', ['m' => $month->translatedFormat('F')])" :value="Money::format($summary->taxable, 0)" icon="graph-up-arrow" color="primary" :hint="__('without GST')" /></div>
        <div class="col-lg-4 d-none d-lg-block"><x-stat-card :label="__('Vehicles')" :value="$contract->vehicles->count()" icon="truck" color="info" /></div>
    </div>

    <div class="card panel-card mb-3" id="days">
        <div class="card-header"><span>{{ __('Attendance and income') }}</span>
            <span class="d-flex align-items-center gap-1"><a href="{{ $mq($month->copy()->subMonth()) }}" class="btn btn-sm btn-light border" aria-label="{{ __('Previous month') }}"><x-icon name="chevron-left" /></a><b class="px-2 text-nowrap">{{ $month->translatedFormat('M Y') }}</b><a @if ($month->copy()->addMonth()->lte(today())) href="{{ $mq($month->copy()->addMonth()) }}" @endif @class(['btn btn-sm btn-light border', 'disabled' => $month->copy()->addMonth()->gt(today())]) aria-label="{{ __('Next month') }}"><x-icon name="chevron-right" /></a></span></div>
        @forelse ($summary->vehicles as $v)
            @php $byDay = $v->logs->keyBy(fn ($l) => $l->log_date->day); $c = (string) ($cost[$v->row->vehicle_id] ?? '0'); $profit = Money::sub($v->amount, $c); @endphp
            <div class="card-body border-bottom">
                <div class="d-flex flex-wrap gap-2 mb-2"><span class="me-auto"><b>{{ $v->row->vehicle->displayRegistration() }}</b> <span class="small text-muted-2">{{ $v->row->vehicle->make }} {{ $v->row->vehicle->model }} · {{ $v->row->rateLabel() }} · {{ $v->row->driver?->name ?? __('No driver') }}</span></span>
                    @if ($canManage && $contract->isActive())<button type="button" class="btn btn-sm btn-light border" data-bs-toggle="modal" data-bs-target="#veh{{ $v->row->id }}"><x-icon name="pencil" />{{ __('Change') }}</button>@endif</div>
                <div class="day-grid">
                    @for ($d = $month->copy(); $d->lte($gridTo); $d->addDay())
                        @php $ds = $d->toDateString(); $in = $ds >= $v->from && $ds <= $v->to; $log = $byDay->get($d->day); $st = ! $in || $d->isFuture() ? 'off' : ($log?->status ?? 'missing'); $label = $d->translatedFormat('d M').': '.($log ? ContractOptions::statuses()[$log->status] : ($st === 'missing' ? __('not filled') : '')); @endphp
                        <a @if ($canManage && $st !== 'off') href="{{ route('operator.attendance.index', ['date' => $ds]) }}" @endif class="day-{{ $st }}" title="{{ $label }}" aria-label="{{ $label }}">{{ $d->day }}</a>
                    @endfor
                </div>
                <div class="d-flex flex-wrap gap-3 small mt-2">
                    <span>{{ __(':w worked, :i idle, :b broken down', ['w' => $v->worked, 'i' => $v->idle, 'b' => $v->breakdown]) }}</span>
                    @if ((float) $v->units)<span>{{ ContractOptions::num($v->units) }} {{ $v->row->unitLabel() }}</span>@endif
                    <span class="ms-md-auto">{{ __('Income') }} <b>{{ Money::format($v->amount, 0) }}</b></span><span>{{ __('Spent') }} <b>{{ Money::format($c, 0) }}</b></span><span>{{ __('Profit') }} <b class="{{ (float) $profit < 0 ? 'text-danger' : 'text-success' }}">{{ Money::format($profit, 0) }}</b></span>
                </div>
            </div>
        @empty
            <x-empty-state icon="truck" :title="__('No vehicle worked in this month')" />
        @endforelse
        <div class="card-body d-flex flex-wrap align-items-center gap-3 small text-muted-2"><span class="day-key day-worked">{{ __('Worked') }}</span><span class="day-key day-idle">{{ __('Stood idle') }}</span><span class="day-key day-breakdown">{{ __('Broken down') }}</span><span class="day-key day-missing">{{ __('not filled') }}</span>
            <span class="ms-md-auto">{{ __('Spent = fuel, service and other expenses you wrote for the vehicle this month.') }}</span>
            @if ($canManage && $contract->isActive())<button type="button" class="btn btn-sm btn-ink" data-bs-toggle="modal" data-bs-target="#addVehicle"><x-icon name="plus-lg" />{{ __('Add vehicle') }}</button>@endif</div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8" id="bills"><div class="card panel-card"><div class="card-header"><span>{{ __('Bills') }}</span>@if ($canManage)<a href="{{ route('operator.contracts.bills.create', $contract) }}" class="btn btn-sm btn-light border"><x-icon name="receipt" />{{ __('Make bill') }}</a>@endif</div>
            <div class="list-group list-group-flush list-modern">
                @forelse ($contract->bills as $b)
                    @php $left = $b->due(); $active = $b->status === 'issued'; @endphp
                    <div class="list-group-item">
                        <div class="d-flex flex-wrap align-items-center gap-3">
                            <span class="me-auto"><b class="d-block">{{ $b->period_from->translatedFormat('d M') }} – {{ $b->period_to->translatedFormat('d M Y') }}</b><span class="small text-muted-2">{{ $b->number }} · {{ Money::format($b->total, 0) }}</span></span>
                            @if (! $active)<span class="badge-soft muted">{{ __('Cancelled') }}</span>
                            @elseif ((float) $left <= 0)<span class="badge-soft ok">{{ __('Money received') }}</span>
                            @else<span class="text-end"><b class="d-block">{{ __(':a left', ['a' => Money::format($left, 0)]) }}</b><span class="small {{ $late($b) ? 'text-danger' : 'text-muted-2' }}">{{ $late($b) ? __('should have come by :d', ['d' => $b->due_on->translatedFormat('d M')]) : __('pay by :d', ['d' => $b->due_on?->translatedFormat('d M')]) }}</span></span>@endif
                        </div>
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            @if ($canManage && $active && (float) $left > 0)<button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#pay{{ $b->id }}"><x-icon name="cash-stack" />{{ __('Money came') }}</button>@endif
                            <a href="{{ route('operator.contracts.bills.pdf', $b) }}" class="btn btn-sm btn-light border"><x-icon name="download" />{{ __('Bill PDF') }}</a>
                            <a href="{{ route('operator.contracts.log-sheet', [$contract, 'from' => $b->period_from->toDateString(), 'to' => $b->period_to->toDateString()]) }}" class="btn btn-sm btn-light border"><x-icon name="download" />{{ __('Log sheet PDF') }}</a>
                            <a href="{{ route('operator.contracts.bills.show', $b) }}" class="btn btn-sm btn-light border">{{ __('See') }}</a>
                            @if ($canManage && $active && $b->contractPayments->sum('amount') <= 0)<button type="button" class="btn btn-sm btn-link text-danger" data-bs-toggle="modal" data-bs-target="#cancel{{ $b->id }}">{{ __('Cancel bill') }}</button>@endif
                        </div>
                        @foreach ($b->contractPayments->whereNull('reverses_id') as $p)
                            <div class="d-flex flex-wrap align-items-center gap-2 small mt-2 {{ $p->reversal ? 'text-decoration-line-through text-muted-2' : '' }}"><span class="me-auto">{{ $p->paid_on->translatedFormat('d M Y') }} · {{ ['receipt' => __('Received'), 'tds' => __('TDS cut'), 'deduction' => __('Other cut')][$p->kind] }}@if ($p->method) · {{ FleetOptions::payoutMethods()[$p->method] ?? $p->method }}@endif @if ($p->reference) · {{ $p->reference }}@endif</span><b>{{ Money::format($p->amount, 0) }}</b>
                                @if ($canManage && ! $p->reversal)<form method="POST" action="{{ route('operator.contracts.payments.undo', $p) }}" data-confirm="{{ __('Undo this entry of :a?', ['a' => Money::format($p->amount, 0)]) }}">@csrf<button class="btn btn-sm btn-link text-danger p-0">{{ __('Undo') }}</button></form>@endif</div>
                        @endforeach
                    </div>
                @empty
                    <x-empty-state icon="receipt" :title="__('No bill yet')" :text="__('At month end press “Make bill”. It is calculated from attendance.')" />
                @endforelse
            </div></div></div>
        <div class="col-lg-4">
            <div class="card panel-card mb-3"><div class="card-header">{{ __('Contract') }}</div><div class="card-body small"><dl class="row mb-0">
                <dt class="col-5 text-muted-2">{{ __('Dates') }}</dt><dd class="col-7">{{ $contract->starts_on->translatedFormat('d M Y') }} – {{ $contract->ends_on?->translatedFormat('d M Y') ?? __('running') }}</dd>
                <dt class="col-5 text-muted-2">GST</dt><dd class="col-7">{{ ContractOptions::gstModes()[$contract->gst_mode] }}@if ($contract->gst_mode !== 'none') · {{ (float) $contract->gst_percent }}%@endif</dd>
                <dt class="col-5 text-muted-2">TDS</dt><dd class="col-7">{{ (float) $contract->tds_percent }}%</dd>
                @if ($contract->company->gstin)<dt class="col-5 text-muted-2">{{ __('Company GSTIN') }}</dt><dd class="col-7">{{ $contract->company->gstin }}</dd>@endif
                @if ($contract->company->contact_name || $contract->company->phone)<dt class="col-5 text-muted-2">{{ __('Person to talk to') }}</dt><dd class="col-7">{{ $contract->company->contact_name }} @if ($contract->company->phone)<a href="tel:+91{{ $contract->company->phone }}">{{ $contract->company->phone }}</a>@endif</dd>@endif
                @if ($contract->notes)<dt class="col-5 text-muted-2">{{ __('Note') }}</dt><dd class="col-7">{{ $contract->notes }}</dd>@endif
            </dl></div>
            @if ($canManage)<div class="card-body border-top"><form method="POST" action="{{ route('operator.contracts.close', $contract) }}" @if ($contract->isActive()) data-confirm="{{ __('Close this contract? Attendance will stop today.') }}" @endif>@csrf<button class="btn btn-sm btn-light border w-100">{{ $contract->isActive() ? __('Work finished – close contract') : __('Open again') }}</button></form></div>@endif</div>
            @can('settings.manage')<div class="card panel-card"><div class="card-body d-flex align-items-center gap-3"><x-icon name="bank" class="fs-4 text-muted-2" /><span class="me-auto small">{{ $hasBank ? __('Your bank account is printed on the bill.') : __('Add your bank account. It is printed on the bill.') }}</span><button type="button" class="btn btn-sm {{ $hasBank ? 'btn-light border' : 'btn-ink' }}" data-bs-toggle="modal" data-bs-target="#bankModal">{{ $hasBank ? __('Change') : __('Add') }}</button></div></div>@endcan
        </div>
    </div>

    @if ($canManage)
        <x-modal id="addVehicle" :title="__('Add vehicle')" :action="route('operator.contracts.vehicles.store', $contract)">
            <div x-data="{ r: @js(['vehicle_id' => '', 'driver_id' => '', 'rate_type' => 'monthly', 'rate' => '', 'meter_unit' => 'none', 'included_units' => '', 'extra_rate' => '', 'idle_paid' => true, 'only_here' => true, 'starts_on' => today()->toDateString(), 'ends_on' => '']) }">@include('operator.contracts._vehicle-fields', ['uid' => 'nv_', 'dates' => true])</div>
        </x-modal>
        @foreach ($contract->vehicles as $row)
            <x-modal :id="'veh'.$row->id" :title="$row->vehicle->displayRegistration()" :action="route('operator.contracts.vehicles.update', $row)" method="PUT">
                <div x-data="{ r: @js(['driver_id' => (string) $row->driver_id, 'rate_type' => $row->rate_type, 'rate' => (float) $row->rate, 'meter_unit' => $row->meter_unit, 'included_units' => (float) $row->included_units, 'extra_rate' => (float) $row->extra_rate, 'idle_paid' => $row->idle_paid, 'starts_on' => $row->starts_on?->toDateString() ?? '', 'ends_on' => $row->ends_on?->toDateString() ?? '']) }">@include('operator.contracts._vehicle-fields', ['uid' => 'v'.$row->id.'_', 'dates' => true, 'fixed' => true])</div>
                <div class="form-text mt-2">{{ __('A new rate is used for all days that are not billed yet. If the rate changes in the middle of a month, first put the last day here, then add the vehicle again with the new rate.') }}</div>
                <button type="submit" form="rm{{ $row->id }}" class="btn btn-sm btn-link text-danger px-0 mt-2">{{ __('Added by mistake? Remove it') }}</button>
            </x-modal>
            <form id="rm{{ $row->id }}" method="POST" action="{{ route('operator.contracts.vehicles.destroy', $row) }}" data-confirm="{{ __('Remove this vehicle from the contract?') }}">@csrf @method('DELETE')</form>
        @endforeach
        @foreach ($contract->bills->where('status', 'issued') as $b)
            @php $left = (float) $b->due(); $first = $b->contractPayments->sum('amount') <= 0; $tds = $first ? min($left, round((float) Money::percent((string) $b->taxable, (string) $contract->tds_percent))) : 0; @endphp
            @if ($left > 0)
                <x-modal :id="'pay'.$b->id" :title="__('Money came')" :action="route('operator.contracts.bills.pay', $b)">
                    <div x-data="{ left: {{ $left }}, amount: {{ $left - $tds }}, tds: {{ $tds }}, cut: 0 }">
                        <p class="small text-muted-2">{{ $b->number }} · {{ __(':a left', ['a' => Money::format($left)]) }}</p>
                        <label class="form-label" for="pa{{ $b->id }}">{{ __('How much came in the bank?') }}</label><input type="number" step="0.01" min="0" inputmode="decimal" name="amount" id="pa{{ $b->id }}" x-model.number="amount" class="form-control form-control-lg fw-bold mb-3">
                        <div class="row g-2 mb-2">
                            <div class="col-6"><label class="form-label" for="pt{{ $b->id }}">{{ __('TDS cut by company') }}</label><input type="number" step="0.01" min="0" inputmode="decimal" name="tds" id="pt{{ $b->id }}" x-model.number="tds" class="form-control"></div>
                            <div class="col-6"><label class="form-label" for="pd{{ $b->id }}">{{ __('Any other cut') }}</label><input type="number" step="0.01" min="0" inputmode="decimal" name="deduction" id="pd{{ $b->id }}" x-model.number="cut" class="form-control"></div>
                        </div>
                        <div class="small mb-3" x-data="{ get rest() { return Math.round((left - (amount || 0) - (tds || 0) - (cut || 0)) * 100) / 100 } }"><span x-show="rest > 0">{{ __('Will still be left:') }} <b x-text="'₹' + rest.toLocaleString('en-IN')"></b></span><span x-show="rest === 0" class="text-success fw-semibold">{{ __('Bill will be fully settled.') }}</span><span x-show="rest < 0" class="text-danger">{{ __('This is more than the bill.') }}</span></div>
                        <div class="row g-2"><div class="col-6"><x-input name="paid_on" :id="'po'.$b->id" type="date" :label="__('Date')" :value="today()->toDateString()" :max="today()->toDateString()" required /></div>
                            <div class="col-6"><x-select name="method" :id="'pm'.$b->id" :label="__('How')" :options="FleetOptions::payoutMethods()" value="bank_transfer" /></div></div>
                        <x-input name="reference" :id="'pr'.$b->id" :label="__('UTR / cheque number (optional)')" maxlength="100" />
                    </div>
                </x-modal>
            @endif
            <x-modal :id="'cancel'.$b->id" :title="__('Cancel bill :no', ['no' => $b->number])" :action="route('operator.contracts.bills.cancel', $b)" :submit="__('Cancel bill')" danger>
                <p class="small text-muted-2">{{ __('A credit note is made, as GST rules ask. Then correct the attendance or rate and make a new bill.') }}</p>
                <x-input name="reason" :id="'cr'.$b->id" :label="__('What was wrong?')" required maxlength="200" />
            </x-modal>
        @endforeach
        @can('settings.manage')@include('operator.contracts._bank')@endcan
    @endif
</x-layouts.panel>
