{{-- Explainer video in the visitor's language. preload=none keeps the page fast; the poster loads when the video is near the screen. --}}
@php
    $loc = app()->getLocale() === 'hi' ? 'hi' : 'en';
    $other = $loc === 'hi' ? 'en' : 'hi';
    $poster = asset("media/video/poster-$loc.webp");
    $file = public_path("media/video/aaochaletaxi-$loc.mp4");
    $uploaded = is_file($file) ? \Illuminate\Support\Carbon::createFromTimestamp(filemtime($file))->toIso8601String() : null;
    // The files keep their names and are cached for days, so a changed file gets a new ?v=.
    $ver = fn (string $f) => asset("media/video/$f").'?v='.substr((string) @md5_file(public_path("media/video/$f")), 0, 8);
    $src = fn (string $l) => asset("media/video/aaochaletaxi-$l.mp4").'?v='.substr((string) @md5_file(public_path("media/video/captions-$l.vtt")), 0, 8);
@endphp
@if ($uploaded)
    <div x-data="lazyVideo(@js($loc), @js(['hi' => [$ver('poster-hi.webp'), $ver('poster-hi-sm.webp')], 'en' => [$ver('poster-en.webp'), $ver('poster-en-sm.webp')]]))" {{ $attributes }}>
        @foreach ([$loc, $other] as $l)
            <video x-show="lang === '{{ $l }}'" @if ($l !== $loc) x-cloak @endif x-effect="if (lang !== '{{ $l }}') $el.pause()" class="video-box" controls playsinline preload="none" width="1280" height="720" :poster="near && lang === '{{ $l }}' ? poster['{{ $l }}'] : null" aria-label="{{ __('How AaoChaleTaxi works') }}">
                <source src="{{ $src($l) }}" type="video/mp4">
                <track kind="captions" src="{{ $ver("captions-$l.vtt") }}" srclang="{{ $l }}" label="{{ $l === 'hi' ? 'हिन्दी' : 'English' }}">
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
