<x-layouts.public :title="__('About us')" :description="__('AaoChaleTaxi makes simple software in Hindi and English for owners of taxis, trucks and machines in India, and helps travellers book checked taxi operators.')">
    <x-page-hero :title="__('Making road travel in India simple, safe and fair')" :lead="__('Simple software for owners of taxis, trucks and machines, and an easy way for travellers to book a checked taxi.')" :crumbs="[__('About us') => null]" />

    <section class="section">
        <div class="container">
            <div class="row g-5 align-items-center">
                <div class="col-lg-6 reveal">
                    <div class="eyebrow">{{ __('Our mission') }}</div>
                    <h2 class="mb-3">{{ __('Easy software for every vehicle owner') }}</h2>
                    <p class="text-muted-2 fs-5">{{ __('Many vehicle owners in India still keep bookings, attendance and payments in a diary. We make software so easy that owners and drivers can use it without training. Money from customers and companies goes directly to the owner, never through us.') }}</p>
                </div>
                <div class="col-lg-6">
                    <div class="row g-3">
                        @foreach ([
                            ['person-walking', __('For travellers'), __('Easy booking, transparent fares and verified operators.')],
                            ['buildings', __('For operators'), __('Bookings, drivers, GST bills and profit of a taxi business in one place.')],
                            ['building-check', __('For company work'), __('Attendance, log sheet and monthly bill for vehicles working in mines, plants and companies.')],
                            ['globe-central-south-asia', __('Made for India'), __('INR pricing, GST invoices, English & Hindi.')],
                        ] as [$ico, $t, $d])
                            <div class="col-sm-6 reveal">
                                <div class="card h-100"><div class="card-body p-4">
                                    <span class="icon-tile mb-3"><x-icon :name="$ico" /></span>
                                    <h3 class="h6 fw-800">{{ $t }}</h3>
                                    <p class="small text-muted-2 mb-0">{{ $d }}</p>
                                </div></div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section bg-surface-2">
        <div class="container">
            <x-section-head :eyebrow="__('Our values')" :title="__('What we stand for')" />
            <div class="row g-3 g-lg-4">
                @foreach ([
                    ['shield-check', __('Trust'), __('Every operator goes through KYC verification before going live on the platform.')],
                    ['currency-rupee', __('Transparency'), __('Fare components — tolls, taxes, allowances — are always shown upfront.')],
                    ['people', __('Customer first'), __('Responsive support and clear, fair cancellation policies.')],
                    ['lock', __('Privacy'), __('Your data is protected and never sold. Each operator’s data is kept separate.')],
                ] as [$ico, $t, $d])
                    <div class="col-sm-6 col-lg-3 reveal">
                        <div class="step text-center">
                            <span class="icon-tile tile-ink mb-3 mx-auto"><x-icon :name="$ico" /></span>
                            <h3 class="h5">{{ $t }}</h3>
                            <p class="text-muted-2 small mb-0">{{ $d }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="cta reveal">
                <div class="row align-items-center g-4 position-relative" style="z-index:1">
                    <div class="col-lg-8"><h2 class="h1 fw-800 mb-2">{{ __('Own taxis, trucks or machines?') }}</h2><p class="mb-0 fs-5">{{ __('Try it free with your own vehicles. No card needed.') }}</p></div>
                    <div class="col-lg-4 text-lg-end"><a href="{{ route('register.operator') }}" class="btn btn-ink btn-lg">{{ __('Start free trial') }}<x-icon name="arrow-right" /></a></div>
                </div>
            </div>
        </div>
    </section>
</x-layouts.public>
