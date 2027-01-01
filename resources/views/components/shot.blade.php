@props(['name', 'alt' => '', 'eager' => false, 'portrait' => false])
{{-- Product screenshot in the visitor's language: public/media/shots/{name}-{en|hi}.webp --}}
@php
    $loc = is_file(public_path("media/shots/$name-".app()->getLocale().'.webp')) ? app()->getLocale() : 'en';
    [$w, $h] = $portrait ? [390, 800] : [1280, 800];
@endphp
<img src="{{ asset("media/shots/$name-$loc.webp") }}" alt="{{ $alt }}" width="{{ $w }}" height="{{ $h }}" @if ($eager) fetchpriority="high" @else loading="lazy" @endif decoding="async" {{ $attributes->class('img-fluid') }}>
