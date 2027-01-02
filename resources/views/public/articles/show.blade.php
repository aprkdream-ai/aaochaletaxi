@php $updated = \Illuminate\Support\Carbon::parse($a['updated']); @endphp
<x-layouts.public type="article" :title="$a['title']" :description="$a['description']">
    <x-slot:head>
        <x-json-ld :data="[
            '@context' => 'https://schema.org', '@type' => 'BlogPosting', 'headline' => $a['title'], 'description' => $a['description'],
            'inLanguage' => app()->getLocale() === 'hi' ? 'hi-IN' : 'en-IN', 'datePublished' => $a['published'], 'dateModified' => $a['updated'], 'image' => asset('og-image.png'),
            'mainEntityOfPage' => \App\Support\Seo::url(url()->current()),
            'author' => ['@type' => 'Organization', 'name' => 'AaoChaleTaxi', 'url' => \App\Support\Seo::url(route('home'), 'en')],
            'publisher' => ['@type' => 'Organization', ...\App\Support\Seo::organization(), 'name' => 'AaoChaleTaxi', 'logo' => ['@type' => 'ImageObject', 'url' => asset('apple-touch-icon.png')]],
        ]" />
    </x-slot:head>
    <x-page-hero :eyebrow="__('Last updated').': '.$updated->translatedFormat('d F Y')" :title="$a['title']" :crumbs="[__('Useful articles') => \App\Support\Seo::route('articles'), $a['title'] => null]" />

    <section class="section"><div class="container"><div class="row g-4 g-lg-5">
        <article class="col-lg-8 prose article">
            <p class="article-answer">{{ $a['intro'] }}</p>
            @if (! empty($a['download']))<p><a href="{{ asset('downloads/'.$a['download']) }}" class="btn btn-primary" download><x-icon name="file-earmark-pdf" />{{ __('Download free PDF') }}</a></p>@endif
            @foreach ($a['sections'] as $s)
                <h2>{{ $s['h'] }}</h2>
                @foreach ($s['p'] ?? [] as $p)<p>{{ $p }}</p>@endforeach
                @if (! empty($s['list']))<ul>@foreach ($s['list'] as $li)<li>{{ $li }}</li>@endforeach</ul>@endif
                @if (! empty($s['table']))
                    <div class="table-responsive"><table class="table table-bordered">
                        <thead><tr>@foreach ($s['table'][0] as $cell)<th scope="col">{{ $cell }}</th>@endforeach</tr></thead>
                        <tbody>@foreach (array_slice($s['table'], 1) as $row)<tr>@foreach ($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>@endforeach</tbody>
                    </table></div>
                @endif
            @endforeach
            <h2>{{ __('Common questions') }}</h2>
            <x-faq :items="collect($a['faqs'])->pluck(1, 0)->all()" />
            <p class="small text-muted-2 mt-4">{{ __('This is general information. Rules and rates can change, so please confirm with your CA or RTO.') }}</p>
        </article>
        <aside class="col-lg-4"><div class="card bg-surface-2"><div class="card-body p-4">
            <h2 class="h5 fw-800">{{ $solution['h1'] }}</h2>
            <p class="text-muted-2">{{ $solution['lead'] }}</p>
            <div class="d-grid gap-2">
                <a href="{{ route('register.operator') }}" class="btn btn-primary">{{ __('Start free trial') }}<x-icon name="arrow-right" /></a>
                <a href="{{ \App\Support\Seo::route('solutions.'.$a['solution']) }}" class="btn btn-light border">{{ __('See how it works') }}</a>
            </div>
        </div></div></aside>
    </div></div></section>

    <section class="section bg-surface-2"><div class="container">
        <h2 class="h3 mb-4">{{ __('Read next') }}</h2>
        <div class="row g-3 g-lg-4">@foreach ($related as $slug => $article)<div class="col-md-4"><x-article-card :slug="$slug" :article="$article" /></div>@endforeach</div>
    </div></section>
</x-layouts.public>
