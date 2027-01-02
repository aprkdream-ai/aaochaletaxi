@props(['slug', 'article'])
<a href="{{ \App\Support\Seo::route('articles.show', $slug) }}" class="card card-hover h-100 text-reset text-decoration-none"><div class="card-body p-4 d-flex gap-3">
    <span class="icon-tile tile-sm flex-shrink-0"><x-icon :name="$article['icon']" /></span>
    <span><h3 class="h6 fw-800 mb-1">{{ $article['title'] }}</h3><span class="small text-muted-2">{{ \Illuminate\Support\Str::limit($article['description'], 110) }}</span></span>
</div></a>
