@props(['title' => null, 'description' => null, 'canonical' => null, 'noindex' => false, 'image' => null])
@php
    $siteName = config('app.name');
    $fullTitle = $title ? $title.' | '.$siteName : $siteName.' — '.__('Taxi Booking & Fleet Software in Hindi and English');
    $description = $description ?? __('Easy software for taxi, truck and machine owners in India: bookings, drivers, GST bills, company contracts and profit. Hindi and English. Free trial.');
    $base = $canonical ?? url()->current();
    // Hindi pages live at ?lang=hi so search engines can index both languages.
    $inLang = fn (string $l) => $l === 'hi' ? $base.(str_contains($base, '?') ? '&' : '?').'lang=hi' : $base;
    $canonical = $noindex ? $base : $inLang(app()->getLocale());
    $image = $image ?? asset('og-image.png');
@endphp
<title>{{ $fullTitle }}</title>
<meta name="description" content="{{ $description }}">
<link rel="canonical" href="{{ $canonical }}">
@unless ($noindex)
<link rel="alternate" hreflang="en-IN" href="{{ $inLang('en') }}">
<link rel="alternate" hreflang="hi-IN" href="{{ $inLang('hi') }}">
<link rel="alternate" hreflang="x-default" href="{{ $inLang('en') }}">
@endunless
<meta name="robots" content="{{ $noindex ? 'noindex, nofollow' : 'index, follow, max-image-preview:large' }}">
@foreach (['google-site-verification' => 'seo_google_verification', 'msvalidate.01' => 'seo_bing_verification'] as $meta => $setting)
@if ($code = \App\Models\PlatformSetting::getValue($setting))
<meta name="{{ $meta }}" content="{{ $code }}">
@endif
@endforeach
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:title" content="{{ $fullTitle }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:image" content="{{ $image }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:locale" content="{{ app()->getLocale() === 'hi' ? 'hi_IN' : 'en_IN' }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $fullTitle }}">
<meta name="twitter:description" content="{{ $description }}">
<meta name="twitter:image" content="{{ $image }}">
