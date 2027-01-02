{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach ($urls as $url)
@php [$en, $hi] = [\App\Support\Seo::url($url['loc'], 'en'), \App\Support\Seo::url($url['loc'], 'hi')]; @endphp
@foreach ([$en, $hi] as $loc)
    <url>
        <loc>{{ $loc }}</loc>
@isset($url['lastmod'])
        <lastmod>{{ $url['lastmod'] }}</lastmod>
@endisset
        <priority>{{ $url['priority'] }}</priority>
        <xhtml:link rel="alternate" hreflang="en-IN" href="{{ $en }}"/>
        <xhtml:link rel="alternate" hreflang="hi-IN" href="{{ $hi }}"/>
        <xhtml:link rel="alternate" hreflang="x-default" href="{{ $en }}"/>
    </url>
@endforeach
@endforeach
</urlset>
