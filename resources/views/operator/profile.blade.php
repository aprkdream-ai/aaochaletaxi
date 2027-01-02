<x-layouts.panel :title="__('Business profile')" panel="operator">
    <x-page-header :title="__('Business profile')" :subtitle="__('Shown on invoices and your booking page')" />
    <form method="POST" action="{{ route('operator.profile.update') }}" enctype="multipart/form-data" data-loading novalidate>
        @csrf @method('PUT')
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card panel-card mb-3"><div class="card-header">{{ __('Business') }}</div><div class="card-body"><div class="row g-2">
                    <div class="col-md-6"><x-input name="name" icon="building" :label="__('Business / brand name')" :value="$tenant->name" required /></div>
                    <div class="col-md-6"><x-input name="legal_name" :label="__('Legal name (as per GST/PAN)')" :value="$tenant->legal_name" /></div>
                    <div class="col-md-6"><x-input name="email" type="email" icon="envelope" :label="__('Business email')" :value="$tenant->email" required /></div>
                    <div class="col-md-6"><x-input name="phone" type="tel" icon="phone" :label="__('Business phone')" :value="$tenant->phone" required inputmode="numeric" /></div>
                    <div class="col-md-6"><x-input name="gstin" label="GSTIN" :value="$tenant->gstin" maxlength="15" style="text-transform:uppercase" :help="__('Optional. 15 characters, e.g. 24ABCDE1234F1Z5')" /></div>
                    <div class="col-md-6"><x-input name="pan" label="PAN" :value="$tenant->pan" maxlength="10" style="text-transform:uppercase" /></div>
                </div></div></div>
                <div class="card panel-card"><div class="card-header">{{ __('Address') }}</div><div class="card-body"><div class="row g-2">
                    <div class="col-12"><x-input name="address_line" icon="geo-alt" :label="__('Street address')" :value="$tenant->address_line" maxlength="255" /></div>
                    <div class="col-md-4"><x-state-select name="state" :label="__('State')" :value="$tenant->state" /></div>
                    <div class="col-md-5"><x-city-input name="city" state-field="state" :label="__('City')" :value="$tenant->city" required /></div>
                    <div class="col-md-3"><x-input name="pincode" :label="__('PIN code')" :value="$tenant->pincode" inputmode="numeric" maxlength="6" /></div>
                </div></div></div>
            </div>
            <div class="col-lg-4">
                <div class="card panel-card mb-3"><div class="card-header">{{ __('Branding') }}</div><div class="card-body" x-data="{ preview: @js($tenant->logoUrl()) }">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="rounded-4 bg-surface-2 d-flex align-items-center justify-content-center overflow-hidden border" style="width:72px;height:72px">
                            <img x-show="preview" :src="preview" alt="{{ __('Logo preview') }}" style="max-width:100%;max-height:100%;object-fit:contain" x-cloak>
                            <span x-show="!preview" class="text-muted-2"><x-icon name="image" class="icon-lg" /></span>
                        </div>
                        <div class="small text-muted-2">{{ __('PNG, JPG or WEBP, up to 1 MB. Square works best.') }}</div>
                    </div>
                    <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="form-control mb-2 @error('logo') is-invalid @enderror" aria-label="{{ __('Logo') }}" @change="const f = $event.target.files[0]; if (f) preview = URL.createObjectURL(f)">
                    @error('logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @if ($tenant->logo_path)<div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="remove_logo"><label class="form-check-label small" for="remove_logo">{{ __('Remove current logo') }}</label></div>@endif
                    <label class="form-label mt-2" for="primary_color">{{ __('Brand colour') }}</label>
                    <input type="color" name="primary_color" id="primary_color" value="{{ old('primary_color', $tenant->primary_color ?: '#ffb703') }}" class="form-control form-control-color w-100">
                </div></div>
                @php $st = $tenant->settings ?? []; @endphp
                @if ($tenant->hasModule(\App\Support\Modules::TAXI))
                <div class="card panel-card mb-3" id="money"><div class="card-header">{{ __('Get money from customers') }}</div><div class="card-body">
                    <x-input name="upi_id" icon="phone" :label="__('Your UPI ID')" :value="$st['upi_id'] ?? null" maxlength="160" placeholder="9876543210@ybl" autocapitalize="none" spellcheck="false" :help="__('Customers pay straight into your bank account. AaoChaleTaxi never holds this money.')" />
                    @if ($link = \App\Support\Upi::link($tenant))
                        <div class="text-center mb-3"><img src="{{ \App\Support\Upi::qr($link) }}" alt="{{ __('UPI QR code') }}" class="pay-qr" width="160" height="160" style="width:160px;height:160px"><div class="small text-muted-2">{{ __('Scan it once with another phone and check that your name appears.') }}</div></div>
                    @endif
                    <x-select name="online_advance_percent" :label="__('Ask for advance before the trip')" :options="['0' => __('No advance'), '10' => '10%', '20' => '20%', '25' => '25%', '30' => '30%', '50' => '50%', '100' => __('Full amount')]" :value="(string) ($st['online_advance_percent'] ?? 0)" :help="__('The customer sees it on the booking page with your QR.')" />
                    <x-switch name="driver_meter" :label="__('Driver writes the car meter reading')" :checked="$st['driver_meter'] ?? true" />
                    <div class="form-text">{{ __('On: extra km are charged. Off: the quoted fare is final and the driver writes nothing.') }}</div>
                </div></div>
                @endif
                <div class="card panel-card mb-3"><div class="card-header">{{ __('Online booking page') }}</div><div class="card-body">
                    <x-switch name="booking_page_enabled" :label="__('Accept bookings on my page')" :checked="$st['booking_page_enabled'] ?? true" />
                    <x-switch name="notify_customers" :label="__('Send SMS / WhatsApp updates to customers')" :checked="$st['notify_customers'] ?? true" />
                    <x-textarea name="about" :label="__('About your service (shown on your page)')" :value="$st['about'] ?? null" rows="3" maxlength="600" />
                </div></div>
                @if ($tenant->hasModule(\App\Support\Modules::TAXI))
                    <div class="card panel-card mb-3"><div class="card-header">{{ __('Marketplace') }} <a href="{{ route('marketplace.search') }}" target="_blank" rel="noopener" class="small fw-normal">{{ __('View') }}</a></div><div class="card-body">
                        <x-switch name="marketplace_enabled" :label="__('List my business on AaoChaleTaxi marketplace')" :checked="$tenant->marketplace_enabled" />
                        <x-textarea name="service_cities" :label="__('Cities you serve (pickup)')" :value="old('service_cities', $tenant->serviceCities->pluck('city')->join(', '))" rows="2" maxlength="2000" :help="__('Comma separated, e.g. Ahmedabad, Gandhinagar, Vadodara. Customers searching from these cities see your fares.')" />
                        <div class="small text-muted-2">{{ __('Commission on marketplace bookings: :p% of the fare (excl. GST & tolls), adjusted in settlements.', ['p' => rtrim(rtrim(\App\Services\Marketplace\MarketplaceService::commissionPercent(), '0'), '.')]) }}</div>
                    </div></div>
                @endif
                <div class="card panel-card"><div class="card-body">
                    <div class="small text-muted-2 mb-1">{{ __('Booking page address') }}</div>
                    <a href="{{ route('microsite.show', $tenant->slug) }}" target="_blank" rel="noopener"><code>{{ url('/o/'.$tenant->slug) }}</code></a>
                    <button class="btn btn-primary w-100 mt-3"><x-icon name="check2" />{{ __('Save profile') }}</button>
                </div></div>
            </div>
        </div>
    </form>
</x-layouts.panel>
