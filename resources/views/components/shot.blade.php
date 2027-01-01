@props(['name', 'alt' => '', 'eager' => false, 'portrait' => false, 'sizes' => null])
{{-- Product screenshot in the visitor's language: public/media/shots/{name}-{en|hi}.webp --}}
@php
    $loc = is_file(public_path("media/shots/$name-".app()->getLocale().'.webp')) ? app()->getLocale() : 'en';
    [$w, $h] = $portrait ? [390, 800] : [1280, 800];
    // ?v= changes with the file, so browsers may keep it for a year.
    $url = fn (string $file) => asset("media/shots/$file").'?v='.@filemtime(public_path("media/shots/$file"));
    $sizes ??= $portrait ? '(max-width: 991px) 45vw, 270px' : '(max-width: 991px) 94vw, 660px';
@endphp
<img src="{{ $url("$name-$loc.webp") }}" srcset="{{ $url("$name-$loc-sm.webp") }} {{ $portrait ? 300 : 720 }}w, {{ $url("$name-$loc.webp") }} {{ $portrait ? 585 : 1280 }}w" sizes="{{ $sizes }}" alt="{{ $alt }}" width="{{ $w }}" height="{{ $h }}" @if (! $eager) loading="lazy" @endif decoding="async" {{ $attributes->class('img-fluid') }}>
