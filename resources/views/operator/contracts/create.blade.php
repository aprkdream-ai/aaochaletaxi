@php
    $blank = ['vehicle_id' => '', 'driver_id' => '', 'rate_type' => 'monthly', 'rate' => '', 'meter_unit' => 'none', 'included_units' => '', 'extra_rate' => '', 'idle_paid' => true, 'only_here' => true];
    $rows = collect(old('vehicles') ?: [$blank])->map(fn ($r) => array_merge($blank, $r, ['idle_paid' => (bool) ($r['idle_paid'] ?? true), 'only_here' => (bool) ($r['only_here'] ?? true)]))->values()->all();
@endphp
<x-layouts.panel :title="__('New contract')" panel="operator">
    <x-page-header :title="__('New contract')" :subtitle="__('Write it once. After that only daily attendance is needed.')"><a href="{{ route('operator.contracts.index') }}" class="btn btn-light"><x-icon name="arrow-left" />{{ __('Back') }}</a></x-page-header>
    @if ($vehicles->isEmpty())
        <div class="card panel-card"><x-empty-state icon="truck" :title="__('First add the vehicle')" :text="__('Add the car, truck or machine you gave to the company. Then come back here.')"><a href="{{ route('operator.vehicles.create') }}" class="btn btn-primary mt-3">{{ __('Add vehicle') }}</a></x-empty-state></div>
    @else
    <form method="POST" action="{{ route('operator.contracts.store') }}" data-loading novalidate class="mx-auto" style="max-width: 860px"
          x-data="{ company: @js((string) old('client_company_id', '')), rows: @js($rows), blank: @js($blank) }">@csrf
        @if ($errors->any())<div class="alert alert-danger rounded-4"><b>{{ __('Please correct this:') }}</b><ul class="mb-0 ps-3">@foreach (array_unique($errors->all()) as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
        <div class="card panel-card mb-3"><div class="card-header">{{ __('Company') }}</div><div class="card-body">
            @if ($companies->isNotEmpty())
                <x-select name="client_company_id" :label="__('Which company?')" :options="$companies->pluck('name', 'id')->all()" :placeholder="__('+ New company')" x-model="company" />
            @endif
            <div x-show="! company">@include('operator.contracts._company-fields')</div>
        </div></div>
        <div class="card panel-card mb-3"><div class="card-header">{{ __('Vehicles and rate') }}</div>
            <template x-for="(r, i) in rows" :key="i"><div class="card-body border-bottom">
                <div class="d-flex justify-content-between mb-2"><b x-text="@js(__('Vehicle')) + ' ' + (i + 1)"></b><button type="button" class="btn btn-sm btn-light border" x-show="rows.length > 1" @click="rows.splice(i, 1)"><x-icon name="x-lg" />{{ __('Remove') }}</button></div>
                @include('operator.contracts._vehicle-fields', ['many' => true])
            </div></template>
            <div class="card-body"><button type="button" class="btn btn-light border w-100" @click="rows.push({ ...blank, rate_type: rows.length ? rows[rows.length - 1].rate_type : 'monthly' })"><x-icon name="plus-lg" />{{ __('Add one more vehicle') }}</button></div>
        </div>
        @include('operator.contracts._contract-fields')
        <button class="btn btn-primary btn-lg w-100"><x-icon name="check2-circle" />{{ __('Save contract') }}</button>
    </form>
    @endif
</x-layouts.panel>
