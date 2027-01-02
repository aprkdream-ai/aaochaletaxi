<x-layouts.public :title="__('Useful articles for taxi and vehicle owners')" :description="__('Simple articles in Hindi and English for owners of taxis, trucks and machines: fare, GST bill, company contract, log sheet, papers, driver account and fuel.')">
    <x-page-hero :eyebrow="__('Useful articles')" :title="__('Simple answers for vehicle owners')" :lead="__('Fare, GST bill, company contract, papers, drivers and fuel, explained in easy words with examples.')" :crumbs="[__('Useful articles') => null]" />
    <section class="section"><div class="container">
        <h2 class="visually-hidden">{{ __('All articles') }}</h2>
        <div class="row g-3 g-lg-4">
            @foreach ($articles as $slug => $article)
                <div class="col-sm-6 col-lg-4"><x-article-card :slug="$slug" :article="$article" /></div>
            @endforeach
        </div>
    </div></section>
    @include('public.partials.cta-demo')
</x-layouts.public>
