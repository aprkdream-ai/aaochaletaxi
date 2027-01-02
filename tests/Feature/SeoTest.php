<?php

namespace Tests\Feature;

use App\Http\Controllers\Public\PageController;
use App\Models\PlatformSetting;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Content;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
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
            foreach (['published', 'updated', 'solution', 'also', 'icon', 'download'] as $same) {
                $this->assertSame($a[$same] ?? null, $hi[$slug][$same] ?? null, "$slug $same");
            }
            $shape = fn (array $x) => array_map(fn ($s) => [array_keys($s), count($s['list'] ?? []), array_map('count', $s['table'] ?? [])], $x['sections']);
            $this->assertSame($shape($a), $shape($hi[$slug]), $slug);
            $this->assertNotEmpty(Content::get("solutions.{$a['solution']}"));
            if (isset($a['download'])) {
                $this->assertFileExists(public_path("downloads/{$a['download']}"));
            }
            $this->get(route('articles.show', [$slug, 'lang' => 'en']))->assertOk()->assertSee($a['title'])->assertSee('"@type":"BlogPosting"', false);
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
        foreach (Content::get('solutions') as $key => $c) {
            $this->assertSame($c['updated'], $dates[route("solutions.$key").'?lang=hi']);
        }
        $this->assertTrue($dates->has(route('home').'/'));
        $this->assertTrue($dates->has(route('home').'/?lang=hi'));
        $this->assertSame('', $dates[route('about')]);
    }

    public function test_every_public_page_has_its_own_title_and_description(): void
    {
        $routes = ['home', 'about', 'services', 'partner', 'contact', ...array_keys(PageController::solutions()), 'app.download', 'help', 'articles', 'marketplace.search'];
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

    public function test_software_pages_match_in_both_languages(): void
    {
        $en = require resource_path('content/en/solutions.php');
        $hi = require resource_path('content/hi/solutions.php');
        $this->assertEqualsCanonicalizing(array_keys(PageController::solutions()), array_map(fn ($k) => "solutions.$k", array_keys($en)));
        $shape = fn (array $c) => [array_keys($c), $c['updated'], $c['shot'], count($c['pain']), count($c['features']), count($c['faqs'])];
        $this->assertSame(array_map($shape, $en), array_map($shape, $hi));
        $this->get(route('solutions.jcb', ['lang' => 'hi']))->assertOk()->assertSee($hi['jcb']['h1'])->assertSee('"@type":"SoftwareApplication"', false)
            ->assertSee(route('solutions.truck').'?lang=hi', false);
    }

    public function test_public_pages_have_one_address(): void
    {
        config(['app.url' => 'https://www.aaochaletaxi.com']);
        foreach ([
            'http://aaochaletaxi.com' => 'https://www.aaochaletaxi.com/',
            'https://aaochaletaxi.com/?lang=hi' => 'https://www.aaochaletaxi.com/?lang=hi',
            'https://aaochaletaxi.com/about/' => 'https://www.aaochaletaxi.com/about',
            'https://aaochaletaxi.com/cabs?from_city=Delhi%20NCR&x=1' => 'https://www.aaochaletaxi.com/cabs?from_city=Delhi%20NCR&x=1',
            'https://aaochaletaxi.com/sitemap.xml' => 'https://www.aaochaletaxi.com/sitemap.xml',
            'https://www.aaochaletaxi.com/about/' => 'https://www.aaochaletaxi.com/about',
            'https://www.aaochaletaxi.com//evil.example/' => 'https://www.aaochaletaxi.com/evil.example',
            'https://aaochaletaxi.com/login/' => 'https://aaochaletaxi.com/login',
        ] as $from => $to) {
            // A plain Request: the test client would drop the trailing slash.
            $response = $this->app->make(Kernel::class)->handle(Request::create($from));
            $this->assertSame([301, $to], [$response->getStatusCode(), $response->headers->get('Location')], $from);
        }
        $html = $this->call('GET', 'https://www.aaochaletaxi.com/')->assertOk()->getContent();
        $this->assertStringContainsString('<link rel="canonical" href="https://www.aaochaletaxi.com/">', $html);
        $this->assertStringContainsString('hreflang="hi-IN" href="https://www.aaochaletaxi.com/?lang=hi"', $html);
        $this->assertStringNotContainsString('//aaochaletaxi.com', $html);
        $this->call('GET', 'https://www.aaochaletaxi.com/?lang=hi')->assertSee('<link rel="canonical" href="https://www.aaochaletaxi.com/?lang=hi">', false);
    }

    public function test_app_login_and_webhooks_work_on_both_hosts(): void
    {
        config(['app.url' => 'https://www.aaochaletaxi.com']);
        $this->call('GET', 'https://aaochaletaxi.com/open')->assertRedirect('https://aaochaletaxi.com/login?app=1');
        $this->call('GET', 'https://aaochaletaxi.com/login')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->call('GET', 'https://aaochaletaxi.com/up')->assertOk();
        $this->assertNotSame(301, $this->call('POST', 'https://aaochaletaxi.com/webhooks/razorpay')->getStatusCode());
        $this->call('GET', 'https://www.aaochaletaxi.com/')->assertHeaderMissing('X-Robots-Tag');
        $this->call('GET', 'https://another-host.test/about')->assertOk(); // unknown hosts are left alone
    }

    public function test_sample_business_page_is_not_indexed(): void
    {
        User::factory()->superAdmin()->create();
        $this->artisan('demo:data', ['action' => 'install'])->assertSuccessful();
        $sample = Tenant::query()->get()->first(fn (Tenant $t) => $t->isSample() && $t->isActive());
        $this->get(route('microsite.show', $sample->slug))->assertOk()->assertSee('content="noindex, nofollow"', false);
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
