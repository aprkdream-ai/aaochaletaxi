@props(['title' => null, 'description' => null, 'canonical' => null, 'noindex' => false, 'image' => null, 'type' => 'website'])
@php
    $siteName = config('app.name');
    $fullTitle = $title ? $title.' | '.$siteName : $siteName.' – '.__('Taxi & Fleet Management Software India');
    $description = $description ?? __('Manage taxi bookings, drivers, vehicles, GST invoices and fleet expenses with AaoChaleTaxi. Easy taxi and fleet management software for Indian operators.');
    $base = $canonical ?? url()->current();
    // Hindi pages live at ?lang=hi so search engines can index both languages.
    $inLang = fn (string $l) => \App\Support\Seo::url($base, $l);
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
<meta property="og:type" content="{{ $type }}">
<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:title" content="{{ $fullTitle }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:image" content="{{ $image }}">
<meta property="og:image:alt" content="{{ $fullTitle }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:locale" content="{{ app()->getLocale() === 'hi' ? 'hi_IN' : 'en_IN' }}">
<meta property="og:locale:alternate" content="{{ app()->getLocale() === 'hi' ? 'en_IN' : 'hi_IN' }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $fullTitle }}">
<meta name="twitter:description" content="{{ $description }}">
<meta name="twitter:image" content="{{ $image }}">
