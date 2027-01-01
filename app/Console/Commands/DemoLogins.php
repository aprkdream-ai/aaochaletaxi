<?php

namespace App\Console\Commands;

use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Models\Booking;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\DemoDataService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Local testing only: fresh sample data plus one login for every role, all with the same password. */
class DemoLogins extends Command
{
    protected $signature = 'demo:logins {--password=Test@12345 : Password for every test login}';

    protected $description = 'Rebuild the sample data and create one test login per role (never on production)';

    private const CUSTOMER_PHONE = '9825012345'; // has bookings in the sample data

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Test logins are not allowed on production.');

            return self::FAILURE;
        }
        $password = (string) $this->option('password');
        if ($this->call('demo:data', ['action' => 'refresh', '--owner-password' => $password, '--driver-password' => $password]) !== self::SUCCESS) {
            return self::FAILURE;
        }

        $tenant = Tenant::query()->where('email', DemoDataService::ACTIVE_EMAIL)->sole();
        DB::transaction(function () use ($tenant, $password) {
            $this->login('superadmin@aaochale.test', 'Test Super Admin', UserType::SuperAdmin, $password);
            $this->login('support@aaochale.test', 'Test Support', UserType::PlatformStaff, $password, role: 'platform-support');
            $this->login('finance@aaochale.test', 'Test Finance', UserType::PlatformStaff, $password, role: 'platform-finance');
            $this->login('manager@shivtravels.test', 'Neha Patel', UserType::Operator, $password, $tenant, 'branch-manager');
            $this->login('booking@shivtravels.test', 'Rohit Shah', UserType::Operator, $password, $tenant, 'booking-manager');
            $this->login('accounts@shivtravels.test', 'Meena Joshi', UserType::Operator, $password, $tenant, 'accountant');
            $customer = $this->login('customer@aaochale.test', 'Priya Shah', UserType::Customer, $password, phone: self::CUSTOMER_PHONE);
            Booking::withoutGlobalScopes()->where('tenant_id', $tenant->id)->where('customer_phone', self::CUSTOMER_PHONE)->update(['customer_user_id' => $customer->id]);
        });

        $this->table(['Role', 'Login'], [
            ['Super admin', 'superadmin@aaochale.test'], ['Platform support', 'support@aaochale.test'], ['Platform finance', 'finance@aaochale.test'],
            ['Owner (taxi + fleet)', DemoDataService::ACTIVE_EMAIL], ['Branch manager', 'manager@shivtravels.test'], ['Booking manager', 'booking@shivtravels.test'], ['Accountant', 'accounts@shivtravels.test'],
            ['Driver', DemoDataService::DRIVER_PHONE], ['Customer', 'customer@aaochale.test'], ['Owner waiting for approval', DemoDataService::PENDING_EMAIL],
        ]);
        $this->info("Password for all: $password");

        return self::SUCCESS;
    }

    private function login(string $email, string $name, UserType $type, string $password, ?Tenant $tenant = null, ?string $role = null, ?string $phone = null): User
    {
        $user = User::withTrashed()->firstOrNew(['email' => $email]);
        $user->fill(['name' => $name, 'password' => $password, 'phone' => $phone]);
        $user->forceFill(['type' => $type, 'status' => UserStatus::Active, 'tenant_id' => $tenant?->id, 'email_verified_at' => now(), 'deleted_at' => null])->save();
        if ($role) {
            $user->roles()->sync([Role::query()->where('tenant_id', $tenant?->id)->where('slug', $role)->sole()->id]);
        }

        return $user;
    }
}
