{{-- One contract vehicle. Alpine scope must hold `r` (the row). $many: inside x-for, names are vehicles[i][field]. --}}
@php
    use App\Support\ContractOptions;
    $name = fn (string $f) => new \Illuminate\Support\HtmlString(($many ?? false) ? ':name="`vehicles[${i}]['.$f.']`" :id="`v${i}_'.$f.'`"' : 'name="'.$f.'" id="'.$uid.$f.'"');
    $for = fn (string $f) => new \Illuminate\Support\HtmlString(($many ?? false) ? ':for="`v${i}_'.$f.'`"' : 'for="'.$uid.$f.'"');
    $fixed = $fixed ?? false;
@endphp
<div class="row g-3">
    @unless ($fixed)
        <div class="col-md-6"><label class="form-label" {{ $for('vehicle_id') }}>{{ __('Vehicle') }}<span class="text-danger"> *</span></label>
            <select {{ $name('vehicle_id') }} x-model="r.vehicle_id" class="form-select" required>
                <option value="">{{ __('Select…') }}</option>
                @foreach ($vehicles as $v)<option value="{{ $v->id }}">{{ $v->displayRegistration() }} · {{ $v->make }} {{ $v->model }}</option>@endforeach
            </select></div>
    @endunless
    <div class="col-md-6"><label class="form-label" {{ $for('driver_id') }}>{{ __('Driver / operator') }}</label>
        <select {{ $name('driver_id') }} x-model="r.driver_id" class="form-select">
            <option value="">{{ __('I will fill attendance myself') }}</option>
            @foreach ($drivers as $d)<option value="{{ $d->id }}">{{ $d->name }}@unless ($d->user_id) ({{ __('no app login') }})@endunless</option>@endforeach
        </select></div>
    <div class="col-6"><label class="form-label" {{ $for('rate_type') }}>{{ __('How does the company pay?') }}</label>
        <select {{ $name('rate_type') }} x-model="r.rate_type" class="form-select">@foreach (ContractOptions::rateTypes() as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
    <div class="col-6"><label class="form-label" {{ $for('rate') }}>{{ __('Rate ₹ (without GST)') }}<span class="text-danger"> *</span></label>
        <input type="number" step="0.01" min="0" inputmode="decimal" {{ $name('rate') }} x-model="r.rate" class="form-control" required></div>
    <div class="col-12" x-show="r.rate_type === 'monthly'">
        <label class="form-label" {{ $for('meter_unit') }}>{{ __('Is there an hour or km limit in a month?') }}</label>
        <select {{ $name('meter_unit') }} x-model="r.meter_unit" class="form-select"><option value="none">{{ __('No limit. Only attendance.') }}</option><option value="hour">{{ __('Yes, hours') }}</option><option value="km">{{ __('Yes, km') }}</option></select></div>
    <div class="col-6" x-show="(r.rate_type === 'monthly' && r.meter_unit !== 'none') || ! ['monthly', 'day'].includes(r.rate_type)">
        <label class="form-label" {{ $for('included_units') }}><span x-text="r.rate_type === 'monthly' ? (r.meter_unit === 'hour' ? @js(__('Hours included')) : @js(__('Km included'))) : @js(__('Minimum in a month (optional)'))"></span></label>
        <input type="number" step="0.01" min="0" inputmode="decimal" {{ $name('included_units') }} x-model="r.included_units" class="form-control" placeholder="0"></div>
    <div class="col-6" x-show="r.rate_type === 'monthly' && r.meter_unit !== 'none'">
        <label class="form-label" {{ $for('extra_rate') }}><span x-text="r.meter_unit === 'hour' ? @js(__('₹ per extra hour')) : @js(__('₹ per extra km'))"></span></label>
        <input type="number" step="0.01" min="0" inputmode="decimal" {{ $name('extra_rate') }} x-model="r.extra_rate" class="form-control" placeholder="0"></div>
    <div class="col-12 small" x-show="['monthly', 'day'].includes(r.rate_type)">
        <label class="d-flex gap-2"><input type="hidden" {{ new \Illuminate\Support\HtmlString(($many ?? false) ? ':name="`vehicles[${i}][idle_paid]`"' : 'name="idle_paid"') }} :value="r.idle_paid ? 1 : 0"><input type="checkbox" class="form-check-input flex-shrink-0" x-model="r.idle_paid"><span>{{ __('Company pays also when the vehicle is ready but stands idle') }}</span></label></div>
    @unless ($fixed)
        <div class="col-12 small"><label class="d-flex gap-2"><input type="hidden" {{ new \Illuminate\Support\HtmlString(($many ?? false) ? ':name="`vehicles[${i}][only_here]`"' : 'name="only_here"') }} :value="r.only_here ? 1 : 0"><input type="checkbox" class="form-check-input flex-shrink-0" x-model="r.only_here"><span>{{ __('This vehicle works only for this company (do not offer it for other trips)') }}</span></label></div>
    @endunless
    @if ($dates ?? false)
        <div class="col-6"><label class="form-label" {{ $for('starts_on') }}>{{ __('First day here') }}</label><input type="date" {{ $name('starts_on') }} x-model="r.starts_on" class="form-control"></div>
        <div class="col-6"><label class="form-label" {{ $for('ends_on') }}>{{ __('Last day here') }}</label><input type="date" {{ $name('ends_on') }} x-model="r.ends_on" class="form-control"><div class="form-text">{{ __('Leave empty while it is running') }}</div></div>
    @endif
</div>
