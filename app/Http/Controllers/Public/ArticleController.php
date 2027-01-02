<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Support\Content;
use Illuminate\View\View;

/** Articles for vehicle owners (resources/content/{en,hi}/articles.php). */
class ArticleController extends Controller
{
    public function index(): View
    {
        return view('public.articles.index', ['articles' => Content::get('articles')]);
    }

    public function show(string $slug): View
    {
        $articles = Content::get('articles');
        abort_unless(isset($articles[$slug]), 404);
        $article = $articles[$slug];
        $others = collect($articles)->except($slug);

        return view('public.articles.show', [
            'slug' => $slug, 'a' => $article,
            'solution' => Content::get("solutions.{$article['solution']}"),
            'related' => $others->where('solution', $article['solution'])->union($others)->take(3)->all(),
        ]);
    }
}
