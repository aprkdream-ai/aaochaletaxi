{{-- Explainer video in the visitor's language. preload=none keeps the page fast; only the poster is loaded. --}}
@php
    $loc = app()->getLocale() === 'hi' ? 'hi' : 'en';
    $other = $loc === 'hi' ? 'en' : 'hi';
    $poster = asset("media/video/poster-$loc.webp");
    $file = public_path("media/video/aaochaletaxi-$loc.mp4");
    $uploaded = is_file($file) ? \Illuminate\Support\Carbon::createFromTimestamp(filemtime($file))->toIso8601String() : null;
    $src = fn (string $l) => asset("media/video/aaochaletaxi-$l.mp4");
@endphp
@if ($uploaded)
    <div x-data="{ lang: '{{ $loc }}' }" {{ $attributes }}>
        @foreach ([$loc, $other] as $l)
            <video x-show="lang === '{{ $l }}'" @if ($l !== $loc) x-cloak @endif x-effect="if (lang !== '{{ $l }}') $el.pause()" class="video-box" controls playsinline preload="none" width="1280" height="720" @if ($l === $loc) poster="{{ asset("media/video/poster-$l.webp") }}" @else :poster="lang === '{{ $l }}' ? '{{ asset("media/video/poster-$l.webp") }}' : null" @endif aria-label="{{ __('How AaoChaleTaxi works') }}">
                <source src="{{ $src($l) }}" type="video/mp4">
                <track kind="captions" src="{{ asset("media/video/captions-$l.vtt") }}" srclang="{{ $l }}" label="{{ $l === 'hi' ? 'हिन्दी' : 'English' }}">
                <a href="{{ $src($l) }}">{{ __('Download the video') }}</a>
            </video>
        @endforeach
        <div class="d-flex justify-content-center mt-3">
            <div class="seg" role="group" aria-label="{{ __('Video language') }}">
                <button type="button" :class="{ active: lang === 'hi' }" @click="lang = 'hi'" lang="hi">हिन्दी में देखें</button>
                <button type="button" :class="{ active: lang === 'en' }" @click="lang = 'en'" lang="en">Watch in English</button>
            </div>
        </div>
    </div>
    <x-json-ld :data="[
        '@context' => 'https://schema.org', '@type' => 'VideoObject',
        'name' => __('How AaoChaleTaxi works'),
        'description' => __('See how to take a booking, send a car and driver, make a GST bill and check your profit.'),
        'thumbnailUrl' => [$poster],
        'uploadDate' => $uploaded,
        'contentUrl' => $src($loc), 'inLanguage' => $loc,
    ]" />
@endif
