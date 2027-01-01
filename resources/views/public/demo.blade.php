<x-layouts.public :title="__('Live demo: try the taxi software now')" :description="__('Open the AaoChaleTaxi live demo in one click. See the owner panel and the driver app with sample data. No sign-up needed. Hindi and English.')">
    <x-page-hero :eyebrow="__('Live demo')" :title="__('Try it now. No sign-up needed.')" :lead="__('Press a button and the real software opens with sample data. Look around freely: nothing can break.')" :crumbs="[__('Live demo') => null]" />
    <section class="section">
        <div class="container">
            @unless ($available)
                <div class="alert alert-warning rounded-4">{{ __('The live demo is being updated. Please watch the video or ask us for a call.') }}</div>
            @endunless
            <div class="row g-4">
                @foreach ([
                    ['owner', 'dashboard', false, 'speedometer2', __('Owner panel'), __('For taxi owners and managers'), [__('Take a booking and see the fare'), __('Cars, papers and expiry dates'), __('Payments, GST bills and profit')]],
                    ['driver', 'driver-home', true, 'phone', __('Driver app'), __('What your driver sees on the phone'), [__('Today’s trips with map'), __('Start the trip with OTP'), __('Daily car check and earnings')]],
                ] as [$role, $shot, $portrait, $ico, $title, $text, $points])
                    <div class="{{ $portrait ? 'col-lg-5' : 'col-lg-7' }}">
                        <div class="card h-100 rounded-xl shadow-soft overflow-hidden"><div class="card-body p-4 p-lg-5 d-flex flex-column">
                            <span class="icon-tile mb-3"><x-icon :name="$ico" /></span>
                            <h2 class="h3 mb-1">{{ $title }}</h2><p class="text-muted-2">{{ $text }}</p>
                            <ul class="check-list mb-4">@foreach ($points as $p)<li><x-icon name="check-circle-fill" />{{ $p }}</li>@endforeach</ul>
                            @if ($available)<div class="mb-4"><x-demo-button :role="$role">{{ $role === 'owner' ? __('Open owner panel') : __('Open driver app') }}</x-demo-button></div>@else<div class="mb-4"><a href="#video" class="btn btn-primary btn-lg"><x-icon name="play-circle-fill" />{{ __('Watch the video') }}</a></div>@endif
                            <div class="mt-auto text-center">@if ($portrait)<x-shot :name="$shot" :alt="$title" portrait class="phone-shot phone-shot-sm" />@else<x-browser-frame :name="$shot" :alt="$title" />@endif</div>
                        </div></div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
    <section class="section bg-surface-2" id="video"><div class="container" style="max-width: 980px"><x-section-head :eyebrow="__('Video')" :title="__('Prefer to watch first?')" /><x-product-video /></div></section>
    @if ($e164 = config('aaochale.support_phone_e164'))
        <section class="section"><div class="container text-center" style="max-width: 820px">
            <x-section-head :title="__('Have a question?')" :text="__('Message or call us. No form to fill. We explain in Hindi or English.')" />
            <div class="d-flex flex-wrap gap-3 justify-content-center">
                <a href="https://wa.me/{{ ltrim($e164, '+') }}?text={{ rawurlencode(__('Hello, I want to know more about AaoChaleTaxi.')) }}" target="_blank" rel="noopener" class="btn btn-success btn-lg"><x-icon name="whatsapp" />{{ __('Chat on WhatsApp') }}</a>
                <a href="tel:{{ $e164 }}" class="btn btn-light border btn-lg"><x-icon name="telephone-fill" />{{ __('Call') }}</a>
            </div>
        </div></section>
    @endif
</x-layouts.public>
