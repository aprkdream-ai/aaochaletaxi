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
                            @if ($available)<div class="mb-4"><x-demo-button :role="$role">{{ $role === 'owner' ? __('Open owner panel') : __('Open driver app') }}</x-demo-button></div>@endif
                            <div class="mt-auto text-center">@if ($portrait)<x-shot :name="$shot" :alt="$title" portrait class="phone-shot phone-shot-sm" />@else<x-browser-frame :name="$shot" :alt="$title" />@endif</div>
                        </div></div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
    <section class="section bg-surface-2" id="video"><div class="container" style="max-width: 980px"><x-section-head :eyebrow="__('Video')" :title="__('Prefer to watch first?')" /><x-product-video /></div></section>
    <section class="section"><div class="container" style="max-width: 820px">
        <x-section-head :title="__('Want us to show you on a call?')" :text="__('Leave your number. We will explain everything in your language.')" />
        <div class="card shadow-soft rounded-xl"><div class="card-body p-4 p-lg-5">@include('public.partials.contact-form', ['type' => 'partner'])</div></div>
    </div></section>
</x-layouts.public>
