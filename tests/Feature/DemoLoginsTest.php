<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Tests\TestCase;

class DemoLoginsTest extends TestCase
{
    public function test_every_role_gets_a_working_login(): void
    {
        User::factory()->superAdmin()->create();
        $this->artisan('demo:logins')->assertSuccessful();
        $this->artisan('demo:logins')->assertSuccessful(); // can be repeated

        foreach ([
            'superadmin@aaochale.test' => 'admin.dashboard', 'support@aaochale.test' => 'admin.dashboard', 'finance@aaochale.test' => 'admin.dashboard',
            'owner@shivtravels.test' => 'operator.dashboard', 'manager@shivtravels.test' => 'operator.dashboard', 'booking@shivtravels.test' => 'operator.dashboard', 'accounts@shivtravels.test' => 'operator.dashboard',
            '9811122233' => 'driver.home', 'customer@aaochale.test' => 'account.dashboard',
        ] as $login => $home) {
            $this->app['cache']->flush();
            $this->post(route('login.store'), ['login' => (string) $login, 'password' => 'Test@12345'])->assertRedirect(route($home));
            $html = $this->get(route($home))->assertOk()->getContent();
            // No dashboard may offer a page that the role is not allowed to open.
            preg_match_all('#href="('.preg_quote(url('/'), '#').'/(?:admin|app|driver|account)[^"\#]*)"#', $html, $links);
            foreach (array_unique($links[1]) as $link) {
                $this->assertNotSame(403, $this->get(html_entity_decode($link))->getStatusCode(), "$login: $link");
            }
            $this->post(route('logout'));
        }
    }

    public function test_production_gets_only_the_sample_business(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $this->app['env'] = 'production';
        $this->artisan('demo:logins', ['--password' => 'short', '--force' => true])->assertFailed();
        $this->artisan('demo:logins', ['--password' => 'A-long-pass-2027', '--force' => true])->assertSuccessful();

        $this->assertSame([$admin->id], User::query()->whereNull('tenant_id')->where('type', '!=', 'customer')->pluck('id')->all());
        $tenant = Tenant::query()->where('email', 'owner@shivtravels.test')->sole();
        $this->assertFalse($tenant->settings['notify_customers']);
        $this->artisan('demo:data', ['action' => 'remove', '--force' => true])->assertSuccessful();
        $this->assertSame([$admin->id], User::withTrashed()->pluck('id')->all());
    }
}
