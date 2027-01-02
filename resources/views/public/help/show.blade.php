<x-layouts.public :title="$topic['title'].' — '.__('User guide')" :description="mb_strlen($topic['intro']) < 60 ? $topic['intro'].' '.__('Easy step-by-step help for taxi and vehicle owners.') : $topic['intro']">
    @if ($key !== 'problems')
        <x-slot:head><x-json-ld :data="['@context' => 'https://schema.org', '@type' => 'HowTo', 'name' => $topic['title'], 'description' => $topic['intro'], 'inLanguage' => app()->getLocale(), 'step' => collect($topic['steps'])->map(fn ($s, $i) => ['@type' => 'HowToStep', 'position' => $i + 1, 'name' => $s[0], 'text' => $s[1]])->all()]" /></x-slot:head>
    @endif
    <x-page-hero :eyebrow="__('User guide')" :title="$topic['title']" :lead="$topic['intro']" :crumbs="[__('User guide') => \App\Support\Seo::route('help'), $topic['title'] => null]" />
    <section class="section"><div class="container">
        <div class="row g-4 g-lg-5">
            <aside class="col-lg-3 order-2 order-lg-1"><nav class="help-nav" aria-label="{{ __('User guide') }}">
                @foreach ($topics as $k => $t)<a href="{{ \App\Support\Seo::route('help.show', $k) }}" @class(['active' => $k === $key])><x-icon :name="$t['icon']" />{{ $t['title'] }}</a>@endforeach
            </nav></aside>
            <div class="col-lg-9 order-1 order-lg-2">
                @include('public.help._topic')
                <div class="d-flex flex-wrap justify-content-between gap-2 mt-5">
                    @if ($prev)<a href="{{ \App\Support\Seo::route('help.show', $prev) }}" class="btn btn-light border"><x-icon name="arrow-left" />{{ $topics[$prev]['title'] }}</a>@else<span></span>@endif
                    @if ($next)<a href="{{ \App\Support\Seo::route('help.show', $next) }}" class="btn btn-ink">{{ $topics[$next]['title'] }}<x-icon name="arrow-right" /></a>@endif
                </div>
            </div>
        </div>
    </div></section>
</x-layouts.public>
