@php
    use App\Http\Controllers\Public\ContactController;

    $initialTrip = old('trip_type', request('trip'));
    $initialTrip = array_key_exists((string) $initialTrip, ContactController::TRIP_TYPES) ? $initialTrip : 'outstation_oneway';
    $prefill = fn (string $key) => \Illuminate\Support\Str::limit((string) request()->string($key), 150, '');

    $demo = app(\App\Services\DemoDataService::class)->available();
    $services = [
        ['signpost-split', __('Outstation one-way'), __('Pay only for the distance you travel. Perfect for intercity drops.'), 'outstation_oneway'],
        ['arrow-repeat', __('Outstation round trip'), __('Keep the car for the whole journey with an experienced driver.'), 'outstation_round'],
        ['airplane', __('Airport transfers'), __('On-time pickups and drops with waiting time included.'), 'airport'],
        ['train-front', __('Railway station'), __('Reliable transfers for early-morning and late-night trains.'), 'railway'],
        ['geo-alt', __('Local city rides'), __('Point-to-point rides within the city in clean, AC cars.'), 'local'],
        ['clock-history', __('Hourly rental'), __('Packages like 4 hrs / 40 km and 8 hrs / 80 km.'), 'hourly'],
        ['sun', __('Full-day rental'), __('A car with driver at your disposal for the whole day.'), 'full_day'],
        ['briefcase', __('Corporate travel'), __('Employee travel with consolidated GST invoices.'), 'corporate'],
    ];

    $routes = [
        ['Delhi', 'Agra'], ['Delhi', 'Jaipur'], ['Mumbai', 'Pune'], ['Mumbai', 'Shirdi'],
        ['Bengaluru', 'Mysuru'], ['Chennai', 'Puducherry'], ['Ahmedabad', 'Udaipur'], ['Hyderabad', 'Vijayawada'],
    ];

    $tour = [
        ['journal-bookmark', __('Booking'), 'booking-new', __('Take a booking in one minute'), __('Write pickup, drop and date. The fare comes on its own. Send it on WhatsApp in one click.'), 'bookings'],
        ['car-front', __('Cars & papers'), 'vehicles', __('Never miss a paper date'), __('Insurance, permit, fitness and PUC: we remind you before they expire.'), 'vehicles'],
        ['receipt', __('GST bill'), 'invoices', __('GST bill in two clicks'), __('See who has paid and who has not. Share the bill as a PDF.'), 'payments'],
        ['building-check', __('Company work'), 'contracts', __('Vehicles working in a company?'), __('The driver marks attendance with one button. At month end the GST bill and log sheet are ready.'), 'company-contracts'],
        ['graph-up-arrow', __('Profit'), 'reports', __('Know your real profit'), __('Income, fuel, service and driver cost of every car, in one report.'), 'reports'],
    ];

    $faqs = [
        __('Is it hard to use?') => __('No. If you can use WhatsApp, you can use AaoChaleTaxi. Everything is in simple Hindi and English, with a guide and a video.'),
        __('My vehicles run in a mine, plant or company. Is it for me?') => __('Yes. Cars, tippers, trucks, JCB and other machines on contract are all supported, with attendance, log sheet, monthly GST bill, TDS and pending payment.'),
        __('Does my customers’ money come to you?') => __('No. Customers and companies pay directly into your own UPI or bank account.'),
        __('Is there a free trial?') => __('Yes. Every new operator gets a free trial of the Starter plan. No credit card is required.'),
        __('Does it work on mobile?') => __('Yes. It works on any phone or computer. There is also a small Android app for owners and drivers.'),
        __('Is my business data safe?') => __('Yes. Only you and the staff you choose can see your data. Other operators can never see it.'),
        __('I only need a taxi. How do I book?') => __('Fill the fare form on this page or compare cabs in your city. A checked operator will call you with the fare.'),
        __('Can I cancel my booking?') => __('Yes. Cancellations more than 24 hours before pickup get a full refund of the advance. See our cancellation & refund policy for details.'),
    ];
@endphp
<x-layouts.public>
    <x-slot:head>
        <x-json-ld :data="array_filter([
            '@context' => 'https://schema.org', '@type' => 'SoftwareApplication', 'name' => 'AaoChaleTaxi', 'url' => route('home'),
            'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web, Android', 'inLanguage' => ['en-IN', 'hi-IN'],
            'description' => __('Easy software for taxi, truck and machine owners in India: bookings, drivers, GST bills, company contracts and profit.'),
            'offers' => $minPrice ? ['@type' => 'Offer', 'price' => $minPrice, 'priceCurrency' => 'INR', 'url' => route('partner')] : null,
        ])" />
        <x-json-ld :data="['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => 'AaoChaleTaxi', 'alternateName' => 'आओ चले टैक्सी', 'url' => route('home'), 'inLanguage' => ['en-IN', 'hi-IN']]" />
    </x-slot:head>

    {{-- ===================== HERO: software for taxi owners ===================== --}}
    <section class="hero hero-product">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6 col-xl-5">
                    <span class="pill mb-4"><span class="pill-dot">{{ __('FREE') }}</span>{{ $demo ? __('Live demo, no sign-up needed') : __('Free trial, no card needed') }}</span>
                    <h1 class="mb-4">{{ __('Your whole taxi business,') }} <span class="text-gradient">{{ __('on one phone.') }}</span></h1>
                    <p class="lead mb-4">{{ __('Bookings, drivers, GST bills and profit in one easy app. For taxis, and for cars, trucks and machines working in companies. In Hindi and English.') }}</p>
                    <div class="d-flex flex-wrap gap-2 mb-4">
                        @if ($demo)<x-demo-button />@else<a href="{{ route('register.operator') }}" class="btn btn-primary btn-lg">{{ __('Start free trial') }}<x-icon name="arrow-right" /></a>@endif
                        <a href="#video" class="btn btn-glass btn-lg"><x-icon name="camera-video" />{{ __('Watch video') }}</a>
                    </div>
                    <div class="hero-points">
                        <span class="d-inline-flex align-items-center gap-2"><x-icon name="check-circle-fill" />{{ __('Free trial') }}</span>
                        <span class="d-inline-flex align-items-center gap-2"><x-icon name="check-circle-fill" />{{ __('No card needed') }}</span>
                        <span class="d-inline-flex align-items-center gap-2"><x-icon name="check-circle-fill" />{{ __('Help on WhatsApp') }}</span>
                    </div>
                    <a href="#quote" class="d-inline-block text-white-50 small fw-semibold mt-4">{{ __('Need a taxi for travel? Get a fare here →') }}</a>
                </div>
                <div class="col-lg-6 col-xl-7">
                    <div class="device-stage">
                        <x-browser-frame name="dashboard" :alt="__('Owner dashboard of AaoChaleTaxi')" eager />
                        <x-shot name="driver-home" :alt="__('Driver app')" portrait eager sizes="150px" class="phone-shot" />
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ===================== TRUST STRIP ===================== --}}
    <div class="container trust-strip">
        <div class="card border-0 shadow-lift rounded-xl"><div class="card-body p-4"><div class="row g-4">
            @foreach ([
                ['lightning-charge-fill', __('Start in 10 minutes'), __('Add a car, a driver and go')],
                ['translate', __('Hindi and English'), __('Change with one button')],
                ['phone-fill', __('Works on every phone'), __('Android app and website')],
                ['shield-lock-fill', __('Your data is only yours'), __('Safe login for each staff')],
            ] as [$ico, $t, $d])
                <div class="col-12 col-sm-6 col-lg-3"><div class="trust-item"><span class="icon-tile tile-sm"><x-icon :name="$ico" /></span><div><div class="t-title">{{ $t }}</div><div class="t-text">{{ $d }}</div></div></div></div>
            @endforeach
        </div></div></div>
    </div>

    {{-- ===================== BEFORE / AFTER ===================== --}}
    <section class="section">
        <div class="container">
            <x-section-head :eyebrow="__('Why AaoChaleTaxi')" :title="__('Diary, calls and WhatsApp? There is an easier way.')" />
            <div class="row g-4">
                <div class="col-lg-6 reveal"><div class="compare-card is-before h-100">
                    <h3 class="h5 mb-3">{{ __('Today') }}</h3>
                    <ul>@foreach ([__('Bookings are lost in calls and chats'), __('Two customers get the same car'), __('A paper expires and you pay a fine'), __('Nobody remembers the balance payment'), __('Log sheet and company bill take two days'), __('Month end: how much did I really earn?')] as $x)<li><x-icon name="x-circle-fill" />{{ $x }}</li>@endforeach</ul>
                </div></div>
                <div class="col-lg-6 reveal"><div class="compare-card is-after h-100">
                    <h3 class="h5 mb-3">{{ __('With AaoChaleTaxi') }}</h3>
                    <ul>@foreach ([__('Every booking in one list'), __('A busy car cannot be booked again'), __('Reminder 30, 15, 7 and 1 day before'), __('Paid and unpaid shown clearly'), __('Log sheet and company bill ready in minutes'), __('Profit of every car on one screen')] as $x)<li><x-icon name="check-circle-fill" />{{ $x }}</li>@endforeach</ul>
                </div></div>
            </div>
        </div>
    </section>

    {{-- ===================== VIDEO ===================== --}}
    <section class="section band-dark" id="video">
        <div class="container" style="max-width: 1000px">
            <x-section-head :eyebrow="__('Watch video')" :title="__('See how it works')" :text="__('From the first booking to the GST bill, explained in simple words.')" />
            <x-product-video />
            <div class="text-center mt-4">@if ($demo)<x-demo-button>{{ __('Now try it yourself') }}</x-demo-button>@else<a href="{{ route('register.operator') }}" class="btn btn-primary btn-lg">{{ __('Start free trial') }}<x-icon name="arrow-right" /></a>@endif</div>
        </div>
    </section>

    {{-- ===================== PRODUCT TOUR ===================== --}}
    <section class="section" x-data="{ tab: 0 }">
        <div class="container">
            <x-section-head :eyebrow="__('Features')" :title="__('Everything a vehicle owner needs')" />
            <div class="tour-tabs mb-4" role="tablist">
                @foreach ($tour as $i => [$ico, $label])
                    <button type="button" role="tab" id="tour-tab-{{ $i }}" aria-controls="tour-{{ $i }}" @class(['active' => $i === 0]) :class="{ active: tab === {{ $i }} }" :aria-selected="tab === {{ $i }}" @click="tab = {{ $i }}"><x-icon :name="$ico" />{{ $label }}</button>
                @endforeach
            </div>
            @foreach ($tour as $i => [$ico, $label, $shot, $head, $text, $topic])
                <div class="row align-items-center g-4 g-lg-5" role="tabpanel" id="tour-{{ $i }}" aria-labelledby="tour-tab-{{ $i }}" x-show="tab === {{ $i }}" @if ($i) x-cloak @endif>
                    <div class="col-lg-4">
                        <h3 class="h2 mb-3">{{ $head }}</h3><p class="text-muted-2 fs-5">{{ $text }}</p>
                        <a href="{{ route('help.show', $topic) }}" class="fw-bold">{{ __('See the steps') }} <x-icon name="arrow-right" /></a>
                    </div>
                    <div class="col-lg-8"><x-browser-frame :name="$shot" :alt="$head" /></div>
                </div>
            @endforeach
            <div class="row g-3 mt-4">
                @foreach ([['solutions.taxi', 'journal-bookmark', __('Taxi booking software')], ['solutions.fleet', 'truck-front', __('Company fleet software')], ['solutions.contract', 'building-check', __('Vehicles on company contract')], ['solutions.driver', 'phone', __('Driver app')]] as [$r, $ico, $t])
                    <div class="col-md-6 col-xl-3"><a class="route-chip" href="{{ route($r) }}"><span class="d-flex align-items-center gap-2"><x-icon :name="$ico" class="text-brand" />{{ $t }}</span><x-icon name="chevron-right" class="arrow" /></a></div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ===================== START + PRICE ===================== --}}
    <section class="section bg-surface-2">
        <div class="container">
            <x-section-head :eyebrow="__('How it works')" :title="__('Start in three easy steps')" />
            <div class="row g-3 g-lg-4 steps">
                @foreach ([['1', 'person-plus', __('Create account'), __('Name, city and mobile number. That is all.')], ['2', 'car-front', __('Add car and driver'), __('Write the number and paper dates.')], ['3', 'journal-check', __('Take a booking'), __('The fare, OTP and bill are ready for you.')]] as [$n, $ico, $t, $d])
                    <div class="col-md-4 reveal"><div class="step"><div class="d-flex justify-content-between align-items-start"><div class="step-no">{{ $n }}</div><x-icon :name="$ico" class="fs-3 text-muted-2 opacity-50" /></div><h3 class="h5">{{ $t }}</h3><p class="text-muted-2 mb-0">{{ $d }}</p></div></div>
                @endforeach
            </div>
            <div class="text-center mt-5">
                <a href="{{ route('register.operator') }}" class="btn btn-primary btn-lg">{{ __('Start free trial') }}<x-icon name="arrow-right" /></a>
                <a href="{{ route('partner') }}#pricing" class="btn btn-ink btn-lg">{{ __('See pricing') }}</a>
                @if ($startingPrice)<p class="small text-muted-2 mt-3 mb-0">{{ __('Plans from :price/month · No credit card needed', ['price' => $startingPrice]) }}</p>@endif
            </div>
        </div>
    </section>

    {{-- ===================== FOR TRAVELLERS: fare quote ===================== --}}
    <section class="section">
        <div class="container">
            <div class="row g-4 g-lg-5">
                <div class="col-lg-6">
                    <x-section-head align="start" :eyebrow="__('For travellers')" :title="__('Need a taxi? Get a fare.')" :text="__('Outstation, airport, railway station or local. A checked operator will call you with a clear fare.')" />
                    <div class="d-flex flex-wrap gap-2 mb-4">
                        @foreach ($services as [$ico, $title, $text, $trip])<a href="{{ route('home', ['trip' => $trip]) }}#quote" class="btn btn-light border btn-sm"><x-icon :name="$ico" />{{ $title }}</a>@endforeach
                    </div>
                    <h3 class="h6 fw-800 mb-3">{{ __('Popular routes') }}</h3>
                    <div class="row g-2 mb-4">
                        @foreach ($routes as [$from, $to])<div class="col-6"><a class="route-chip py-2 small" href="{{ route('home', ['pickup' => $from, 'drop' => $to]) }}#quote"><span>{{ __($from) }} → {{ __($to) }}</span></a></div>@endforeach
                    </div>
                    <a href="{{ route('marketplace.search') }}" class="btn btn-ink">{{ __('Compare cabs') }}<x-icon name="arrow-right" /></a>
                </div>
                <div class="col-lg-6" id="quote">
                    <div class="quote-card p-3 p-sm-4" x-data="quoteForm('{{ $initialTrip }}')">
                        <div class="d-flex justify-content-between align-items-center mb-3 px-1">
                            <h2 class="h5 mb-0">{{ __('Get a fare quote') }}</h2>
                            <span class="badge-soft ok"><x-icon name="lightning-charge-fill" /> {{ __('Quick callback') }}</span>
                        </div>

                        <div class="trip-tabs mb-3" role="tablist" aria-label="{{ __('Trip type') }}">
                            @foreach (['outstation' => ['signpost-split', __('Outstation')], 'local' => ['geo-alt', __('Local')], 'transfer' => ['airplane', __('Airport')], 'rental' => ['clock-history', __('Rental')]] as $g => [$ico, $lbl])
                                <button type="button" role="tab" :class="{ active: group === '{{ $g }}' }" :aria-selected="group === '{{ $g }}'" @click="pick('{{ $g }}')"><x-icon :name="$ico" />{{ $lbl }}</button>
                            @endforeach
                        </div>

                        <form method="POST" action="{{ route('enquiry.store') }}" data-loading novalidate>
                            @csrf
                            <input type="hidden" name="trip_type" :value="trip" value="{{ $initialTrip }}">
                            <input type="text" name="website" class="d-none" tabindex="-1" autocomplete="off" aria-hidden="true">

                            <div class="mb-3 d-flex flex-wrap gap-2">
                                <div class="seg" x-show="group === 'outstation'">
                                    <button type="button" :class="{ active: trip === 'outstation_oneway' }" @click="trip = 'outstation_oneway'">{{ __('One-way') }}</button>
                                    <button type="button" :class="{ active: trip === 'outstation_round' }" @click="trip = 'outstation_round'">{{ __('Round trip') }}</button>
                                </div>
                                <div class="seg" x-show="group === 'local'" x-cloak>
                                    <button type="button" :class="{ active: trip === 'local' }" @click="trip = 'local'">{{ __('City ride') }}</button>
                                    <button type="button" :class="{ active: trip === 'corporate' }" @click="trip = 'corporate'">{{ __('Corporate') }}</button>
                                </div>
                                <div class="seg" x-show="group === 'transfer'" x-cloak>
                                    <button type="button" :class="{ active: trip === 'airport' }" @click="trip = 'airport'">{{ __('Airport') }}</button>
                                    <button type="button" :class="{ active: trip === 'railway' }" @click="trip = 'railway'">{{ __('Railway station') }}</button>
                                </div>
                                <div class="seg" x-show="group === 'rental'" x-cloak>
                                    <button type="button" :class="{ active: trip === 'hourly' }" @click="trip = 'hourly'">{{ __('Hourly') }}</button>
                                    <button type="button" :class="{ active: trip === 'full_day' }" @click="trip = 'full_day'">{{ __('Full day') }}</button>
                                </div>
                            </div>
                            @error('trip_type')<div class="text-danger small mb-2">{{ $message }}</div>@enderror

                            <div class="row g-2">
                                <div class="col-sm-6"><x-place-input name="pickup" :label="__('Pickup')" :value="$prefill('pickup')" :placeholder="__('City or location')" required maxlength="150" /></div>
                                <div class="col-sm-6"><x-place-input name="drop" icon="flag-fill" :label="__('Drop')" :value="$prefill('drop')" :placeholder="__('Optional for rentals')" maxlength="150" /></div>
                                <div class="col-sm-6"><x-input name="travel_date" type="date" icon="calendar-event" :label="__('Travel date')" required :min="now()->toDateString()" :value="now()->addDay()->toDateString()" /></div>
                                <div class="col-sm-6"><x-input name="phone" type="tel" icon="phone" :label="__('Mobile number')" required inputmode="numeric" maxlength="14" placeholder="98XXXXXXXX" autocomplete="tel-national" /></div>
                                <div class="col-12"><x-input name="name" icon="person" :label="__('Your name')" required maxlength="150" autocomplete="name" /></div>
                            </div>
                            <button class="btn btn-primary btn-lg w-100" type="submit">{{ __('Get best fare') }}<x-icon name="arrow-right" /></button>
                            <p class="small text-muted-2 text-center mt-3 mb-0"><x-icon name="lock-fill" /> {{ __('We only use your number to share your quote.') }}</p>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ===================== APP ===================== --}}
    <section class="section band-dark">
        <div class="container"><div class="row align-items-center g-5">
            <div class="col-lg-7">
                <div class="eyebrow on-dark">{{ __('Mobile app') }}</div>
                <h2 class="display-6 fw-800 mb-3">{{ __('Your taxi business in your pocket') }}</h2>
                <p class="fs-5 mb-4">{{ __('One app for owners, drivers and customers. Log in and it opens the right screen for you.') }}</p>
                <a href="{{ route('app.download') }}" class="btn btn-primary btn-lg"><x-icon name="android2" />{{ __('Get the app') }}</a>
            </div>
            <div class="col-lg-5 text-center"><div class="phone-pair"><x-shot name="driver-trip" :alt="__('Driver app')" portrait class="phone-shot" /><x-shot name="owner-mobile" :alt="__('Owner panel')" portrait class="phone-shot" /></div></div>
        </div></div>
    </section>

    {{-- ===================== ARTICLES ===================== --}}
    <section class="section bg-surface-2">
        <div class="container">
            <x-section-head :eyebrow="__('Useful articles')" :title="__('Simple answers for vehicle owners')" />
            <div class="row g-3 g-lg-4">@foreach (array_slice(\App\Support\Content::get('articles'), 0, 6) as $slug => $article)<div class="col-md-6 col-lg-4"><x-article-card :slug="$slug" :article="$article" /></div>@endforeach</div>
            <div class="text-center mt-4"><a href="{{ route('articles') }}" class="btn btn-ink">{{ __('See all articles') }}<x-icon name="arrow-right" /></a></div>
        </div>
    </section>

    {{-- ===================== FAQ ===================== --}}
    <section class="section">
        <div class="container"><div class="row g-5">
            <div class="col-lg-4">
                <x-section-head align="start" :eyebrow="__('FAQ')" :title="__('Questions? We have answers.')" :text="__('Can’t find what you are looking for? Our team is happy to help.')" />
                <a href="{{ route('help') }}" class="btn btn-ink">{{ __('Open user guide') }}<x-icon name="arrow-right" /></a>
            </div>
            <div class="col-lg-8"><x-faq :items="$faqs" /></div>
        </div></div>
    </section>
    @include('public.partials.cta-demo')
</x-layouts.public>
