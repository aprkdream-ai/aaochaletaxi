{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach ($urls as $url)
@foreach (['', '?lang=hi'] as $suffix)
    <url>
        <loc>{{ $url['loc'].$suffix }}</loc>
        <xhtml:link rel="alternate" hreflang="en-IN" href="{{ $url['loc'] }}"/>
        <xhtml:link rel="alternate" hreflang="hi-IN" href="{{ $url['loc'] }}?lang=hi"/>
        <xhtml:link rel="alternate" hreflang="x-default" href="{{ $url['loc'] }}"/>
        @isset($url['lastmod'])<lastmod>{{ $url['lastmod'] }}</lastmod>@endisset

        <priority>{{ $url['priority'] }}</priority>
    </url>
@endforeach
@endforeach
</urlset>
