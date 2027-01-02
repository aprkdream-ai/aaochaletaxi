<x-layouts.public :title="$c['title']" :description="$c['description']">
    <x-slot:head><x-json-ld :data="\App\Support\Seo::software($prices, ['url' => \App\Support\Seo::url(url()->current()), 'description' => $c['description'], 'featureList' => $c['features']])" /></x-slot:head>
    <section class="hero hero-sm">
        <div class="container">
            <x-breadcrumbs :items="[$c['eyebrow'] => null]" />
            <div class="row align-items-center g-4 g-lg-5">
                <div class="{{ empty($c['portrait']) ? 'col-lg-6' : 'col-lg-7' }}">
                    <div class="eyebrow on-dark">{{ $c['eyebrow'] }}</div>
                    <h1 class="mb-3">{{ $c['h1'] }}</h1>
                    <p class="lead mb-4">{{ $c['lead'] }}</p>
                    <div class="d-flex flex-wrap gap-2">
                        <x-demo-button :role="$page === 'driver' ? 'driver' : 'owner'" />
                        <a href="{{ route('register.operator') }}" class="btn {{ app(\App\Services\DemoDataService::class)->available() ? 'btn-glass' : 'btn-primary' }} btn-lg">{{ __('Start free trial') }}</a>
                    </div>
                    @if ($startingPrice)<p class="small mt-3 mb-0 text-white-50">{{ __('Plans from :price/month · No credit card needed', ['price' => $startingPrice]) }}</p>@endif
                </div>
                <div class="{{ empty($c['portrait']) ? 'col-lg-6' : 'col-lg-5 text-center' }}">
                    @if (empty($c['portrait']))<x-browser-frame :name="$c['shot']" :alt="$c['title']" eager />@else<x-shot :name="$c['shot']" :alt="$c['title']" portrait eager class="phone-shot" />@endif
                </div>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <x-section-head :eyebrow="__('Your problem, our answer')" :title="__('Does this happen to you too?')" />
            <div class="row g-3 g-lg-4">
                @foreach ($c['pain'] as [$problem, $answer])
                    <div class="col-md-6 reveal"><div class="card h-100"><div class="card-body p-4">
                        <p class="fw-800 mb-2 d-flex gap-2"><x-icon name="x-circle-fill" class="text-danger mt-1 flex-shrink-0" /><span>{{ $problem }}</span></p>
                        <p class="mb-0 text-muted-2 d-flex gap-2"><x-icon name="check-circle-fill" class="text-success mt-1 flex-shrink-0" /><span>{{ $answer }}</span></p>
                    </div></div></div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section bg-surface-2">
        <div class="container">
            <div class="row g-4 g-lg-5">
                <div class="col-lg-5"><x-section-head align="start" :eyebrow="__('Features')" :title="__('What you get')" />
                    <ul class="check-list">@foreach ($c['features'] as $f)<li><x-icon name="check-circle-fill" />{{ $f }}</li>@endforeach</ul>
                </div>
                <div class="col-lg-7"><x-section-head align="start" :eyebrow="__('FAQ')" :title="__('Common questions')" /><x-faq :items="collect($c['faqs'])->pluck(1, 0)->all()" /></div>
            </div>
        </div>
    </section>
    @php $articles = collect(\App\Support\Content::get('articles'))->filter(fn ($a) => $a['solution'] === $page || in_array($page, $a['also'] ?? [], true)); @endphp
    @if ($articles->isNotEmpty())
        <section class="section"><div class="container">
            <x-section-head :eyebrow="__('Useful articles')" :title="__('Learn more in easy words')" />
            <div class="row g-3 g-lg-4 justify-content-center">@foreach ($articles as $slug => $article)<div class="col-md-6 col-lg-4"><x-article-card :slug="$slug" :article="$article" /></div>@endforeach</div>
        </div></section>
    @endif
    <section class="section{{ $articles->isNotEmpty() ? ' pt-0' : '' }}"><div class="container">
        <h2 class="h4 mb-3">{{ __('More from AaoChaleTaxi') }}</h2>
        <div class="row g-2 g-lg-3">
            @foreach (\App\Http\Controllers\Public\PageController::solutions() as $routeName => $label)
                @continue(request()->routeIs($routeName))
                <div class="col-sm-6 col-lg-3"><a class="route-chip" href="{{ \App\Support\Seo::route($routeName) }}"><span>{{ $label }}</span><x-icon name="chevron-right" class="arrow" /></a></div>
            @endforeach
        </div>
    </div></section>
    @include('public.partials.cta-demo')
</x-layouts.public>
