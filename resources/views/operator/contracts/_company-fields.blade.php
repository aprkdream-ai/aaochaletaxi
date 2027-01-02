@php $co = $company ?? null; @endphp
<div class="row g-2">
    <div class="col-md-6"><x-input name="company_name" :label="__('Company name')" :value="$co?->name" required maxlength="150" :placeholder="__('e.g. Northern Coalfields Limited')" /></div>
    <div class="col-md-6"><x-state-select name="state" :label="__('State of the company')" :value="$co?->state" required :help="__('Decides CGST + SGST or IGST')" /></div>
    <div class="col-md-6"><x-input name="gstin" :label="__('GST number of the company')" :value="$co?->gstin" maxlength="15" style="text-transform:uppercase" autocomplete="off" /></div>
    <div class="col-md-6"><x-input name="address" :label="__('Address for the bill')" :value="$co?->address" maxlength="255" /></div>
    <div class="col-md-4"><x-input name="contact_name" :label="__('Person to talk to')" :value="$co?->contact_name" maxlength="100" /></div>
    <div class="col-md-4"><x-input name="phone" type="tel" :label="__('Mobile number')" :value="$co?->phone" maxlength="14" inputmode="numeric" /></div>
    <div class="col-md-4"><x-input name="email" type="email" :label="__('Email')" :value="$co?->email" maxlength="150" /></div>
</div>
