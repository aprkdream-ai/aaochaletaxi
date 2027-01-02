@php use App\Support\ContractOptions; $c = $contract ?? null; @endphp
<div class="card panel-card mb-3"><div class="card-header">{{ __('Work') }}</div><div class="card-body"><div class="row g-2">
    <div class="col-md-6"><x-input name="site" :label="__('Where will the vehicle work?')" :value="$c?->site" maxlength="120" :placeholder="__('e.g. Jayant mine, Singrauli')" /></div>
    <div class="col-md-6"><x-input name="work_order_no" :label="__('Work order number')" :value="$c?->work_order_no" maxlength="60" :help="__('It is printed on the bill')" /></div>
    <div class="col-6"><x-input name="starts_on" type="date" :label="__('Start date')" :value="$c ? $c->starts_on->toDateString() : today()->startOfMonth()->toDateString()" required /></div>
    <div class="col-6"><x-input name="ends_on" type="date" :label="__('End date')" :value="$c?->ends_on?->toDateString()" :help="__('We remind you 30 days before')" /></div>
</div></div></div>
<div class="card panel-card mb-3" x-data="{ gst: @js(old('gst_mode', $c?->gst_mode ?? ($hasGst ? 'charge' : 'none'))) }"><div class="card-header">{{ __('GST, TDS and payment') }}</div><div class="card-body"><div class="row g-2">
    <div class="col-md-8"><x-select name="gst_mode" :label="__('GST on the bill')" :options="ContractOptions::gstModes()" :value="$c?->gst_mode ?? ($hasGst ? 'charge' : 'none')" x-model="gst" />
        @unless ($hasGst)<div class="form-text mt-n2 mb-3" x-show="gst === 'charge'">{{ __('To add GST, first write your GST number in Business profile.') }}</div>@endunless</div>
    <div class="col-md-4" x-show="gst !== 'none'"><x-input name="gst_percent" type="number" step="0.01" min="0" max="40" :label="__('GST %')" :value="$c && (float) $c->gst_percent ? (float) $c->gst_percent : 18" /></div>
    <div class="col-6"><x-input name="tds_percent" type="number" step="0.01" min="0" max="30" :label="__('TDS the company cuts (%)')" :value="$c ? (float) $c->tds_percent : 2" /></div>
    <div class="col-6"><x-input name="payment_days" type="number" min="0" max="365" :label="__('Company pays in how many days?')" :value="$c?->payment_days ?? 30" /></div>
</div>
<div class="small text-muted-2">{{ __('Not sure about GST or TDS? See the work order or ask your accountant. You can change it later.') }}</div>
<details class="mt-3"><summary class="small fw-semibold">{{ __('More') }}</summary><div class="row g-2 mt-1">
    <div class="col-md-4"><x-input name="sac" :label="__('SAC code')" :value="$c?->sac ?? '996601'" maxlength="8" inputmode="numeric" :help="__('996601 = vehicle with driver')" /></div>
    <div class="col-md-8"><x-input name="notes" :label="__('Note for yourself')" :value="$c?->notes" maxlength="500" /></div>
</div></details></div></div>
