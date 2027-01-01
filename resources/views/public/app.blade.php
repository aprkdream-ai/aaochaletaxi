<x-layouts.public :title="__('Download the app')" :description="__('Download the AaoChaleTaxi Android app for taxi owners and drivers. Small size, Hindi and English. iPhone users can add it to the home screen.')">
    <x-slot:head>
        <x-json-ld :data="['@context' => 'https://schema.org', '@type' => 'MobileApplication', 'name' => 'AaoChaleTaxi', 'operatingSystem' => 'ANDROID', 'applicationCategory' => 'BusinessApplication', 'inLanguage' => ['en', 'hi'], 'url' => route('app.download'), 'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'INR']]" />
    </x-slot:head>
    <section class="hero hero-sm">
        <div class="container">
            <x-breadcrumbs :items="[__('Mobile app') => null]" />
            <div class="row align-items-center g-5">
                <div class="col-lg-7">
                    <div class="eyebrow on-dark">{{ __('Mobile app') }}</div>
                    <h1 class="mb-3">{{ __('Your taxi business in your pocket') }}</h1>
                    <p class="lead mb-4">{{ __('One app for owners, drivers and customers. Log in and it opens the right screen for you.') }}</p>
                    <div class="d-flex flex-wrap gap-3">
                    @if ($apk)
                        <a href="{{ $apk['url'] }}" class="btn btn-primary btn-lg" download data-turbo="false"><x-icon name="android2" />{{ __('Download for Android') }}<span class="opacity-75 small">{{ $apk['size'] }}</span></a>
                    @endif
                    <a href="#iphone" class="btn btn-glass btn-lg"><x-icon name="apple" />{{ __('I have an iPhone') }}</a>
                    </div>
                    <div class="hero-points mt-4">
                        <span class="d-inline-flex align-items-center gap-2"><x-icon name="download" />{{ __('Very small size') }}</span>
                        <span class="d-inline-flex align-items-center gap-2"><x-icon name="arrow-repeat" />{{ __('Updates on its own') }}</span>
                        <span class="d-inline-flex align-items-center gap-2"><x-icon name="translate" />{{ __('Hindi and English') }}</span>
                    </div>
                </div>
                <div class="col-lg-5 text-center"><div class="phone-pair"><x-shot name="driver-home" :alt="__('Driver app')" portrait eager class="phone-shot" /><x-shot name="owner-mobile" :alt="__('Owner panel')" portrait eager class="phone-shot" /></div></div>
            </div>
        </div>
    </section>
    <section class="section"><div class="container">
        <div class="row g-4">
            <div class="col-lg-6"><div class="card h-100 rounded-xl"><div class="card-body p-4 p-lg-5">
                <h2 class="h4 mb-4"><x-icon name="android2" class="text-success" /> {{ __('Install on Android') }}</h2>
                <ol class="step-list">@foreach ([__('Press “Download for Android” on your phone.'), __('Open the downloaded file. If the phone asks, press “Settings” and allow installing from this browser.'), __('Press “Install” and then “Open”.'), __('Log in with your mobile number and password. Tick “Keep me logged in”.')] as $s)<li>{{ $s }}</li>@endforeach</ol>
                <p class="small text-muted-2 mb-0"><x-icon name="shield-check" /> {{ __('Android shows this message for every app that is not from Play Store. Download the app only from aaochaletaxi.com.') }}</p>
            </div></div></div>
            <div class="col-lg-6" id="iphone"><div class="card h-100 rounded-xl"><div class="card-body p-4 p-lg-5">
                <h2 class="h4 mb-4"><x-icon name="apple" /> {{ __('Use on iPhone') }}</h2>
                <ol class="step-list">@foreach ([__('Open aaochaletaxi.com/open in Safari.'), __('Log in with your mobile number and password.'), __('Press the Share button at the bottom.'), __('Choose “Add to Home Screen”. The icon appears like an app.')] as $s)<li>{{ $s }}</li>@endforeach</ol>
            </div></div></div>
        </div>
    </div></section>
    @include('public.partials.cta-demo')
</x-layouts.public>
