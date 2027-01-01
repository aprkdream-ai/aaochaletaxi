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
use Illuminate\Support\Str;

/**
 * Fresh sample data plus one login per role, all with the same password.
 * On production only the sample business gets logins (platform staff would see real customers) and the password is strong.
 */
class DemoLogins extends Command
{
    protected $signature = 'demo:logins {--password= : Password for every test login} {--force : Skip the confirmation in production}';

    protected $description = 'Rebuild the sample data and create one test login per role';

    private const CUSTOMER_PHONE = '9825012345'; // has bookings in the sample data

    public function handle(): int
    {
        $live = app()->isProduction();
        $password = (string) ($this->option('password') ?: ($live ? Str::password(14, symbols: false) : 'Test@12345'));
        if ($live && strlen($password) < 12) {
            $this->error('Use at least 12 characters on production.');

            return self::FAILURE;
        }
        if ($live && ! $this->option('force') && ! $this->confirm('Rebuild the sample business on PRODUCTION?')) {
            return self::FAILURE;
        }
        if ($this->callSilently('demo:data', ['action' => 'refresh', '--force' => true, '--owner-password' => $password, '--driver-password' => $password]) !== self::SUCCESS) {
            $this->error('Sample data could not be created. Run demo:data refresh to see why.');

            return self::FAILURE;
        }

        $tenant = Tenant::query()->where('email', DemoDataService::ACTIVE_EMAIL)->sole();
        $rows = DB::transaction(function () use ($tenant, $password, $live) {
            $rows = [];
            if (! $live) {
                $this->login('superadmin@aaochale.test', 'Test Super Admin', UserType::SuperAdmin, $password);
                $this->login('support@aaochale.test', 'Test Support', UserType::PlatformStaff, $password, role: 'platform-support');
                $this->login('finance@aaochale.test', 'Test Finance', UserType::PlatformStaff, $password, role: 'platform-finance');
                $rows = [['Super admin', 'superadmin@aaochale.test'], ['Platform support', 'support@aaochale.test'], ['Platform finance', 'finance@aaochale.test']];
            }
            $this->login('manager@shivtravels.test', 'Neha Patel', UserType::Operator, $password, $tenant, 'branch-manager');
            $this->login('booking@shivtravels.test', 'Rohit Shah', UserType::Operator, $password, $tenant, 'booking-manager');
            $this->login('accounts@shivtravels.test', 'Meena Joshi', UserType::Operator, $password, $tenant, 'accountant');
            // No phone on the customer account: the number could belong to somebody who signs up later.
            $customer = $this->login(DemoDataService::CUSTOMER_EMAIL, 'Priya Shah', UserType::Customer, $password);
            Booking::withoutGlobalScopes()->where('tenant_id', $tenant->id)->where('customer_phone', self::CUSTOMER_PHONE)->update(['customer_user_id' => $customer->id]);

            return $rows;
        });

        $this->table(['Role', 'Login'], [...$rows,
            ['Owner (taxi + fleet)', DemoDataService::ACTIVE_EMAIL], ['Branch manager', 'manager@shivtravels.test'], ['Booking manager', 'booking@shivtravels.test'], ['Accountant', 'accounts@shivtravels.test'],
            ['Driver', DemoDataService::DRIVER_PHONE], ['Customer', DemoDataService::CUSTOMER_EMAIL], ['Owner waiting for approval', DemoDataService::PENDING_EMAIL],
        ]);
        $this->info("Password for all: $password");

        return self::SUCCESS;
    }

    private function login(string $email, string $name, UserType $type, string $password, ?Tenant $tenant = null, ?string $role = null): User
    {
        $user = User::withTrashed()->firstOrNew(['email' => $email]);
        $user->fill(['name' => $name, 'password' => $password]);
        $user->forceFill(['type' => $type, 'status' => UserStatus::Active, 'tenant_id' => $tenant?->id, 'email_verified_at' => now(), 'deleted_at' => null])->save();
        if ($role) {
            $user->roles()->sync([Role::query()->where('tenant_id', $tenant?->id)->where('slug', $role)->sole()->id]);
        }

        return $user;
    }
}
