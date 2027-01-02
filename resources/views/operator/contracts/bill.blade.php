@php
    use App\Support\Money;
    $future = $to->isFuture();
    $q = ['from' => $from->toDateString(), 'to' => $to->toDateString()];
    $adj = collect(old('adjustments', []))->values()->map(fn ($a) => ['label' => $a['label'] ?? '', 'amount' => $a['amount'] ?? '', 'sign' => $a['sign'] ?? 'cut'])->all();
@endphp
<x-layouts.panel :title="__('Make bill')" panel="operator">
    <x-page-header :title="__('Make bill')" :subtitle="$contract->company->name.($contract->site ? ' · '.$contract->site : '')"><a href="{{ route('operator.contracts.show', $contract) }}" class="btn btn-light"><x-icon name="arrow-left" />{{ __('Back') }}</a></x-page-header>
    <div class="mx-auto" style="max-width: 860px">
        <form method="GET" class="card panel-card mb-3"><div class="card-body row g-2 align-items-end">
            <div class="col-6 col-md-5"><label class="form-label small" for="b_from">{{ __('From') }}</label><input type="date" name="from" id="b_from" value="{{ $q['from'] }}" class="form-control"></div>
            <div class="col-6 col-md-5"><label class="form-label small" for="b_to">{{ __('To') }}</label><input type="date" name="to" id="b_to" value="{{ $q['to'] }}" class="form-control"></div>
            <div class="col-12 col-md-2"><button class="btn btn-ink w-100 px-1">{{ __('Show') }}</button></div>
        </div></form>

        @error('to')<div class="alert alert-danger rounded-4">{{ $message }}</div>@enderror
        @if ($existing)
            <div class="alert alert-warning rounded-4">{{ __('Bill :no already covers these days.', ['no' => $existing->number]) }} <a href="{{ route('operator.contracts.bills.show', $existing) }}">{{ __('See that bill') }}</a></div>
        @elseif ($future)
            <div class="next-tip mb-3"><x-icon name="info-circle" /><div>{{ __('This month is still running. You can make the bill on :d. Till then this is only an estimate.', ['d' => $to->translatedFormat('d M')]) }}</div></div>
        @endif
        @if ($bill->missing)
            <div class="alert alert-warning rounded-4 d-flex flex-wrap gap-2 align-items-center"><span class="me-auto">{{ trans_choice('{1} Attendance of 1 day is not filled.|[2,*] Attendance of :n days is not filled.', $bill->missing, ['n' => $bill->missing]) }} {{ __('Empty days of a monthly vehicle are counted as present. Other vehicles get no money for empty days.') }}</span><a href="{{ route('operator.contracts.show', [$contract, 'month' => $from->format('Y-m')]) }}#days" class="btn btn-sm btn-ink">{{ __('Fill them') }}</a></div>
        @endif
        @if ($bill->no_reading)<div class="alert alert-warning rounded-4">{{ trans_choice('{1} Meter reading is missing on 1 day.|[2,*] Meter reading is missing on :n days.', $bill->no_reading, ['n' => $bill->no_reading]) }}</div>@endif

        <form method="POST" action="{{ route('operator.contracts.bills.store', $contract) }}" x-data="{ adj: @js($adj) }"
              data-confirm="{{ __('Make the final bill? A GST bill cannot be edited, but you can cancel it and make it again.') }}" data-confirm-tone="primary">@csrf
            <input type="hidden" name="from" value="{{ $q['from'] }}"><input type="hidden" name="to" value="{{ $q['to'] }}">
            <div class="card panel-card mb-3"><div class="card-header">{{ __('Made from attendance') }}</div><div class="list-group list-group-flush list-modern">
                @forelse ($bill->vehicles as $v)
                    <div class="list-group-item d-flex gap-3"><span class="me-auto min-w-0"><b class="d-block">{{ $v->row->vehicle->displayRegistration() }}</b>
                        <span class="small text-muted-2">{{ $v->row->rateLabel() }} · {{ __(':w worked, :i idle, :b broken down', ['w' => $v->worked, 'i' => $v->idle, 'b' => $v->breakdown]) }}@if ((float) $v->units) · {{ \App\Support\ContractOptions::num($v->units) }} {{ $v->row->unitLabel() }}@endif</span>
                        @if (count($v->lines) > 1)@foreach ($v->lines as $line)<span class="small text-muted-2 d-block" lang="en">{{ \Illuminate\Support\Str::after($line['description'], ' - ') }}: {{ Money::format($line['amount']) }}</span>@endforeach @endif</span>
                        <b class="text-nowrap">{{ Money::format($v->amount) }}</b></div>
                @empty
                    <x-empty-state icon="truck" :title="__('No vehicle worked in these days')" />
                @endforelse
            </div></div>

            <div class="card panel-card mb-3"><div class="card-header">{{ __('Anything to cut or add?') }} <span class="small fw-normal text-muted-2">{{ __('Diesel given by the company, penalty, toll…') }}</span></div><div class="card-body d-grid gap-2">
                <template x-for="(a, i) in adj" :key="i"><div class="row g-2 align-items-center">
                    <div class="col-12 col-md-5"><input :name="`adjustments[${i}][label]`" x-model="a.label" class="form-control" maxlength="200" placeholder="{{ __('Reason, e.g. Diesel by company') }}" aria-label="{{ __('Reason') }}"></div>
                    <div class="col-5 col-md-3"><select :name="`adjustments[${i}][sign]`" x-model="a.sign" class="form-select" aria-label="{{ __('Cut or add') }}"><option value="cut">{{ __('Cut (−)') }}</option><option value="add">{{ __('Add (+)') }}</option></select></div>
                    <div class="col-5 col-md-3"><input type="number" step="0.01" min="0" :name="`adjustments[${i}][amount]`" x-model="a.amount" class="form-control" placeholder="₹" aria-label="{{ __('Amount') }}"></div>
                    <div class="col-2 col-md-1"><button type="button" class="btn btn-light border px-2" @click="adj.splice(i, 1)" aria-label="{{ __('Remove') }}"><x-icon name="x-lg" /></button></div>
                </div></template>
                @error('adjustments.*')<div class="small text-danger">{{ $message }}</div>@enderror
                <button type="button" class="btn btn-light border" @click="adj.push({ label: '', amount: '', sign: 'cut' })"><x-icon name="plus-lg" />{{ __('Cut or add an amount') }}</button>
            </div></div>

            <div class="card panel-card mb-3"><div class="card-body" x-data="{ base: {{ (float) $bill->taxable }}, pct: {{ $contract->gst_mode === 'charge' ? (float) $bill->gst_percent : 0 }}, f: (n) => '₹' + n.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }">
                <div x-data="{ get net() { return base + adj.reduce((s, a) => s + (a.sign === 'cut' ? -1 : 1) * (parseFloat(a.amount) || 0), 0) } }">
                    <div class="d-flex justify-content-between py-1"><span>{{ __('Amount before GST') }}</span><b x-text="f(net)">{{ Money::format($bill->taxable) }}</b></div>
                    @if ($contract->gst_mode === 'charge')<div class="d-flex justify-content-between py-1"><span>{{ $bill->inter_state ? 'IGST' : 'CGST + SGST' }} {{ (float) $bill->gst_percent }}%</span><b x-text="f(net * pct / 100)">{{ Money::format($bill->gst) }}</b></div>
                    @elseif ($contract->gst_mode === 'reverse')<div class="small text-muted-2 py-1">{{ __('GST is paid by the company itself (reverse charge), so it is not added here.') }}</div>@endif
                    <div class="d-flex justify-content-between align-items-center pt-2 border-top fs-4"><b>{{ __('Total bill') }}</b><b x-text="'₹' + Math.round(net * (1 + pct / 100)).toLocaleString('en-IN')">{{ Money::format($bill->total, 0) }}</b></div>
                </div>
            </div></div>
            @unless ($hasBank)
                <div class="alert alert-warning rounded-4 d-flex flex-wrap gap-2 align-items-center"><span class="me-auto">{{ __('Your bank account is not on the bill yet. The company will not know where to pay.') }}</span>@can('settings.manage')<button type="button" class="btn btn-sm btn-ink" data-bs-toggle="modal" data-bs-target="#bankModal">{{ __('Add bank account') }}</button>@endcan</div>
            @endunless
            <div class="d-grid gap-2 d-md-flex">
                <button class="btn btn-primary btn-lg flex-fill" @disabled($existing || $future)><x-icon name="receipt" />{{ __('Make the bill') }}</button>
                <a href="{{ route('operator.contracts.log-sheet', [$contract] + $q) }}" class="btn btn-light border btn-lg"><x-icon name="download" />{{ __('Log sheet PDF') }}</a>
            </div>
        </form>
    </div>
    @can('settings.manage')@include('operator.contracts._bank')@endcan
</x-layouts.panel>
