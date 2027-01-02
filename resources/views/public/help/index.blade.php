<x-layouts.public :title="__('User guide: how to use AaoChaleTaxi')" :description="__('Simple step-by-step guide in Hindi and English: add cars and drivers, take bookings, make GST bills, see profit and use the driver app.')">
    <x-page-hero :eyebrow="__('User guide')" :title="__('How can we help you?')" :lead="__('Short, simple steps with pictures. Choose what you want to do.')" :crumbs="[__('User guide') => null]">
        <div class="d-flex flex-wrap gap-2 mt-4">
            <a href="#video" class="btn btn-primary"><x-icon name="play-circle-fill" />{{ __('Watch the video') }}</a>
            @if (is_file(public_path('downloads/user-guide-'.app()->getLocale().'.pdf')))<a href="{{ asset('downloads/user-guide-'.app()->getLocale().'.pdf') }}" class="btn btn-glass" download><x-icon name="file-earmark-pdf" />{{ __('Download guide (PDF)') }}</a>@endif
        </div>
    </x-page-hero>
    <section class="section"><div class="container">
        <div class="row g-3 g-lg-4">
            @foreach ($topics as $key => $t)
                <div class="col-sm-6 col-lg-4"><a href="{{ \App\Support\Seo::route('help.show', $key) }}" class="card card-hover h-100 text-reset text-decoration-none"><div class="card-body p-4 d-flex gap-3">
                    <span class="icon-tile tile-sm flex-shrink-0"><x-icon :name="$t['icon']" /></span>
                    <span><h2 class="h6 fw-800 mb-1">{{ $t['title'] }}</h2><span class="small text-muted-2">{{ $t['intro'] }}</span></span>
                </div></a></div>
            @endforeach
        </div>
    </div></section>
    <section class="section bg-surface-2" id="video"><div class="container" style="max-width: 980px"><x-section-head :eyebrow="__('Video')" :title="__('Learn by watching')" /><x-product-video /></div></section>
    @include('public.partials.cta-demo')
</x-layouts.public>
