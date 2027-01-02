<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\TenantServiceCity;
use App\Services\DemoDataService;
use App\Services\Marketplace\MarketplaceService;
use App\Support\Content;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(DemoDataService $demo): Response
    {
        $routes = ['home' => '1.0', 'about' => '0.6', 'services' => '0.8', 'partner' => '0.8', 'contact' => '0.6', 'demo' => '0.9', 'app.download' => '0.8', 'help' => '0.8',
            'legal.privacy' => '0.3', 'legal.terms' => '0.3', 'legal.refund' => '0.3', 'legal.shipping' => '0.3'];

        if (! $demo->available()) {
            unset($routes['demo']);
        }

        $articles = Content::get('articles');
        $solutions = collect(Content::get('solutions'))->map(fn ($c, $k) => ['loc' => route("solutions.$k"), 'priority' => '0.9', 'lastmod' => $c['updated']])->values();
        $urls = collect($routes)->map(fn ($priority, $name) => ['loc' => route($name), 'priority' => $priority])->values()
            ->merge($solutions)
            ->merge(collect(array_keys(Content::get('guide')))->map(fn ($k) => ['loc' => route('help.show', $k), 'priority' => '0.6']))
            ->push(['loc' => route('articles'), 'priority' => '0.7', 'lastmod' => collect($articles)->max('updated')])
            ->merge(collect($articles)->map(fn ($a, $k) => ['loc' => route('articles.show', $k), 'priority' => '0.7', 'lastmod' => $a['updated']])->values())
            ->push(['loc' => route('marketplace.search'), 'priority' => '0.8'])
            ->merge(collect(app(MarketplaceService::class)->listedCities())
                ->map(fn ($c) => ['loc' => route('marketplace.city', TenantServiceCity::key($c)), 'priority' => '0.7']));

        return response()->view('public.sitemap', ['urls' => $urls])->header('Content-Type', 'application/xml');
    }
}
