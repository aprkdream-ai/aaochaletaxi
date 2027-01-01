<?php

namespace Tests\Feature;

use App\Enums\BookingType;
use App\Models\FareRule;
use App\Models\User;
use App\Notifications\NewLeadAlert;
use App\Services\Booking\FareCalculator;
use App\Services\Marketplace\MarketplaceService;
use App\Support\Content;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Live demo, user guide, app page, languages and lead alerts. */
class PublicGrowthTest extends TestCase
{
    private function installDemo(): void
    {
        User::factory()->superAdmin()->create();
        $this->artisan('demo:data', ['action' => 'install'])->assertSuccessful();
    }

    public function test_new_pages_render_in_both_languages(): void
    {
        foreach (['app.download', 'help', 'solutions.taxi', 'solutions.fleet', 'solutions.driver', 'legal.privacy', 'legal.terms', 'legal.refund', 'legal.shipping'] as $route) {
            $this->get(route($route, ['lang' => 'en']))->assertOk()->assertSee('<html lang="en"', false);
            $this->get(route($route, ['lang' => 'hi']))->assertOk()->assertSee('<html lang="hi"', false)->assertSee('hreflang="en"', false);
        }
    }

    public function test_every_guide_topic_opens_and_languages_match(): void
    {
        $en = require resource_path('content/en/guide.php');
        $hi = require resource_path('content/hi/guide.php');
        $this->assertSame(array_keys($en), array_keys($hi));
        foreach ($en as $key => $topic) {
            $this->assertCount(count($topic['steps']), $hi[$key]['steps'], $key);
            $this->get(route('help.show', $key))->assertOk()->assertSee($topic['title']);
            foreach ($topic['shot'] ? ['en', 'hi'] : [] as $l) {
                $this->assertFileExists(public_path("media/shots/{$topic['shot']}-$l.webp"));
            }
        }
        $this->get('/help/not-a-topic')->assertNotFound();
        $this->assertNotEmpty(Content::get('guide'));
    }

    public function test_every_hindi_text_keeps_its_placeholders(): void
    {
        $pick = fn (string $s) => collect(preg_match_all('/:[a-zA-Z_]+/', $s, $m) ? $m[0] : [])->unique()->sort()->values()->all();
        foreach (json_decode(file_get_contents(lang_path('hi.json')), true, flags: JSON_THROW_ON_ERROR) as $en => $hi) {
            $this->assertSame($pick($en), $pick($hi), $en);
            $this->assertSame(substr_count($en, '|'), substr_count($hi, '|'), $en);
        }
    }

    public function test_demo_opens_with_one_click_and_is_read_only(): void
    {
        $this->installDemo();
        $this->get(route('demo', ['lang' => 'hi']))->assertOk()->assertSee('<html lang="hi"', false);
        $this->post(route('demo.start', 'owner'))->assertRedirect(route('operator.dashboard'));
        $this->get(route('operator.dashboard'))->assertOk();
        $this->get(route('operator.leads.index'))->assertOk()->assertSee('Udaipur');

        $before = User::query()->count();
        $this->from(route('operator.staff.create'))->post(route('operator.staff.store'), ['name' => 'X', 'email' => 'x@example.com'])->assertRedirect(route('operator.staff.create'))->assertSessionHas('info');
        $this->assertSame($before, User::query()->count());
        $this->patchJson('/app/profile', [])->assertStatus(405);
        $this->putJson(route('operator.profile.update'), ['name' => 'Hacked'])->assertForbidden()->assertJson(['demo' => true]);

        $this->post(route('logout'), ['next' => 'register'])->assertRedirect(route('register.operator'));
        $this->post(route('demo.start', 'driver'))->assertRedirect(route('driver.home'));
        $this->get(route('driver.home'))->assertOk();
    }

    public function test_demo_button_never_replaces_a_real_login(): void
    {
        $this->installDemo();
        $user = User::factory()->superAdmin()->create();
        $this->actingAs($user)->post(route('demo.start', 'owner'))->assertRedirect(route($user->homeRoute()));
        $this->assertAuthenticatedAs($user);
    }

    public function test_demo_operator_is_hidden_from_real_customers_in_production(): void
    {
        $this->installDemo();
        $market = $this->app->make(MarketplaceService::class);
        $this->assertContains('Ahmedabad', $market->listedCities());
        $this->app['env'] = 'production';
        $this->assertSame([], $market->listedCities());
        $this->assertCount(0, $market->operatorsIn('Ahmedabad'));
        $this->app['env'] = 'testing';
    }

    public function test_language_link_is_remembered(): void
    {
        $this->get('/?lang=hi')->assertOk()->assertSee('<html lang="hi"', false);
        $this->get(route('about'))->assertSee('<html lang="hi"', false);
        $this->get('/?lang=xx')->assertOk()->assertSee('<html lang="hi"', false);
        $this->get(route('about', ['lang' => 'en']))->assertSee('<html lang="en"', false);
    }

    public function test_owner_gets_an_alert_for_a_new_enquiry(): void
    {
        Notification::fake();
        $this->post(route('contact.store'), ['name' => 'Asha', 'phone' => '9876543210', 'subject' => 'Demo', 'message' => 'Please call me about the software.'])->assertSessionHasNoErrors();
        Notification::assertSentOnDemand(NewLeadAlert::class, fn ($n, $channels, $to) => $to->routes['mail'] === config('aaochale.owner_email'));
    }

    public function test_sitemap_lists_new_pages_in_hindi_too(): void
    {
        $this->get(route('sitemap'))->assertOk()->assertSee(route('help.show', 'bookings'))->assertDontSee(route('demo'))->assertSee('lang=hi', false)->assertSee('hreflang="hi', false);
    }

    public function test_app_start_url_opens_the_right_screen(): void
    {
        $this->get(route('app.open'))->assertRedirect(route('login', ['app' => 1]));
        $this->get(route('login', ['app' => 1]))->assertOk()->assertSee('checked', false);
        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin)->get(route('app.open'))->assertRedirect(route('admin.dashboard'));
        $links = json_decode(file_get_contents(public_path('.well-known/assetlinks.json')), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('com.aaochaletaxi.app', $links[0]['target']['package_name']);
    }

    public function test_fare_records_stay_english_while_the_screen_is_hindi(): void
    {
        app()->setLocale('hi');
        $rule = new FareRule(['vehicle_category_id' => 1, 'booking_type' => BookingType::OutstationOneway, 'base_fare' => 0, 'per_km' => 10, 'min_km' => 100, 'driver_allowance' => 300, 'night_charge' => 0, 'night_start' => '22:00:00', 'night_end' => '06:00:00', 'waiting_free_min' => 0, 'waiting_per_min' => 0, 'gst_percent' => 5]);
        $snap = app(FareCalculator::class)->calculate($rule, ['distance_km' => 50, 'pickup_at' => now()->setTime(12, 0), 'tolls' => 100]);
        $this->assertSame('Distance charge', $snap['lines'][0]['label']);
        $this->assertSame('100 km × ₹10.00 (minimum 100 km)', str_replace('₹10 ', '₹10.00 ', $snap['lines'][0]['detail']));
        $shown = FareCalculator::localize($snap);
        $this->assertSame('दूरी का किराया', $shown['lines'][0]['label']);
        $this->assertStringContainsString('100 किमी', $shown['lines'][0]['detail']);
        $this->assertSame($snap['total'], $shown['total']);
    }

    public function test_page_not_found_uses_the_chosen_language(): void
    {
        $this->withUnencryptedCookie('lang', 'hi')->get('/no-such-page')->assertNotFound()->assertSee('यह पेज नहीं मिला');
        $this->get('/locale/hi')->assertPlainCookie('lang', 'hi');
    }

    public function test_demo_page_asks_for_no_details(): void
    {
        $this->installDemo();
        config(['aaochale.support_phone_e164' => '+919000000001']);
        $this->get(route('demo'))->assertOk()->assertDontSee('name="phone"', false)->assertDontSee('action="'.route('contact.store').'"', false)->assertSee('https://wa.me/919000000001', false);
    }

    public function test_site_offers_no_demo_when_none_is_installed(): void
    {
        foreach (['home', 'app.download', 'help', 'solutions.taxi', 'partner', 'contact'] as $route) {
            $this->get(route($route))->assertOk()->assertDontSee('/demo', false)->assertDontSee('ive demo')->assertSee(route('register.operator'), false);
        }
        $this->get(route('demo'))->assertRedirect(route('home').'#video');
        $this->post(route('demo.start', 'owner'))->assertRedirect(route('home').'#video');
        $this->assertGuest();

        $this->installDemo();
        $this->get(route('home'))->assertSee(route('demo'), false);
        $this->artisan('demo:data', ['action' => 'remove'])->assertSuccessful();
        $this->get(route('home'))->assertDontSee('/demo', false);
    }
}
