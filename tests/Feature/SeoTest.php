<?php

namespace Tests\Feature;

use App\Models\PlatformSetting;
use App\Models\User;
use App\Support\Content;
use Tests\TestCase;

/** Articles, sitemap, page tags and the "Google & social" admin settings. */
class SeoTest extends TestCase
{
    public function test_articles_open_in_both_languages_and_match(): void
    {
        $en = require resource_path('content/en/articles.php');
        $hi = require resource_path('content/hi/articles.php');
        $this->assertSame(array_keys($en), array_keys($hi));
        foreach ($en as $slug => $a) {
            foreach (['updated', 'solution', 'icon', 'download'] as $same) {
                $this->assertSame($a[$same] ?? null, $hi[$slug][$same] ?? null, "$slug $same");
            }
            $shape = fn (array $x) => array_map(fn ($s) => [array_keys($s), count($s['list'] ?? []), array_map('count', $s['table'] ?? [])], $x['sections']);
            $this->assertSame($shape($a), $shape($hi[$slug]), $slug);
            $this->assertNotEmpty(Content::get("solutions.{$a['solution']}"));
            if (isset($a['download'])) {
                $this->assertFileExists(public_path("downloads/{$a['download']}"));
            }
            $this->get(route('articles.show', [$slug, 'lang' => 'en']))->assertOk()->assertSee($a['title'])->assertSee('"@type":"Article"', false);
            $this->get(route('articles.show', [$slug, 'lang' => 'hi']))->assertOk()->assertSee($hi[$slug]['title']);
        }
        $this->get(route('articles'))->assertOk();
        $this->get('/blog/not-an-article')->assertNotFound();
    }

    public function test_sitemap_has_articles_with_their_date(): void
    {
        $xml = simplexml_load_string($this->get(route('sitemap'))->assertOk()->getContent());
        $dates = collect(iterator_to_array($xml->url, false))->mapWithKeys(fn ($u) => [(string) $u->loc => (string) $u->lastmod]);
        foreach (Content::get('articles') as $slug => $a) {
            $this->assertSame($a['updated'], $dates[route('articles.show', $slug)]);
        }
        $this->assertSame('', $dates[route('about')]);
    }

    public function test_every_public_page_has_its_own_title_and_description(): void
    {
        $routes = ['home', 'about', 'services', 'partner', 'contact', 'solutions.taxi', 'solutions.fleet', 'solutions.contract', 'solutions.driver', 'app.download', 'help', 'articles', 'marketplace.search'];
        foreach (['en', 'hi'] as $lang) {
            $seen = [];
            foreach ($routes as $route) {
                $html = $this->get(route($route, ['lang' => $lang]))->assertOk()->getContent();
                preg_match('/<title>(.*?)<\/title>/s', $html, $t);
                preg_match('/<meta name="description" content="(.*?)"/s', $html, $d);
                $this->assertNotContains($t[1], $seen, $route);
                $this->assertNotContains($d[1], $seen, $route);
                $this->assertSame(1, substr_count($html, '<h1'), $route);
                array_push($seen, $t[1], $d[1]);
            }
        }
    }

    public function test_admin_saves_google_code_and_social_links(): void
    {
        $this->get(route('home'))->assertDontSee('google-site-verification', false)->assertDontSee('sameAs', false);
        $code = 'AbC_123-xyzAbC_123-xyzAbC_123-xyz0123456789';
        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin)->get(route('admin.settings.edit', ['group' => 'seo']))->assertOk();
        $this->put(route('admin.settings.update'), ['group' => 'seo', 'seo_google_verification' => '<meta name="google-site-verification" content="'.$code.'" />', 'social_youtube' => 'https://youtube.com/@aaochaletaxi'])->assertSessionHasNoErrors();
        $this->assertSame($code, PlatformSetting::getValue('seo_google_verification'));
        $this->get(route('home'))->assertSee('<meta name="google-site-verification" content="'.$code.'">', false)->assertSee('"sameAs":["https://youtube.com/@aaochaletaxi"]', false);

        $this->put(route('admin.settings.update'), ['group' => 'seo', 'seo_google_verification' => '"><script>alert(1)</script>', 'social_facebook' => 'javascript:alert(1)'])->assertSessionHasErrors(['seo_google_verification', 'social_facebook']);
    }
}
