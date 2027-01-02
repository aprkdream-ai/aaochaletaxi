<?php

namespace App\Services;

use App\Enums\BusinessType;
use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\ContactMessage;
use App\Models\Driver;
use App\Models\Expense;
use App\Models\FleetDocument;
use App\Models\PlatformSetting;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\SupportTicket;
use App\Models\Tenant;
use App\Models\TenantServiceCity;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Models\VehicleExpense;
use App\Models\VehicleMaintenance;
use App\Services\Booking\BookingService;
use App\Services\Booking\CustomerNotifier;
use App\Services\Finance\DriverEarningsService;
use App\Services\Finance\InvoiceService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Creates (and removes) a clearly-labelled demo dataset for trying the product.
 * Production-safe: no invoices are issued (keeps GST invoice numbering gap-free) and no notifications are sent.
 */
class DemoDataService
{
    public const MARKER = 'demo_data';

    private const AVAILABLE_KEY = 'demo:available';

    public const ACTIVE_EMAIL = 'owner@shivtravels.test';

    public const DRIVER_PHONE = '9811122233';

    public const CUSTOMER_EMAIL = 'customer@aaochale.test';

    public const PENDING_EMAIL = 'owner@ganeshcabs.test';

    public function __construct(
        private TenantOnboardingService $onboarding,
        private TenantAdminService $tenants,
        private SubscriptionService $subscriptions,
        private SupportTicketService $support,
        private DriverService $drivers,
        private TenantContext $context,
    ) {}

    public function exists(): bool
    {
        return Tenant::withTrashed()->whereIn('email', [self::ACTIVE_EMAIL, self::PENDING_EMAIL])->exists();
    }

    /**
     * @param  array{owner:string, driver:string}  $passwords
     * @return array<string, string> created logins
     */
    public function install(User $admin, array $passwords, bool $withInvoice, string $suffix = ''): array
    {
        if ($this->exists()) {
            throw new RuntimeException('Demo data already exists. Remove it first.');
        }
        Cache::forget(self::AVAILABLE_KEY);
        foreach (['9876500001', '9876500002', '9811122233', '9811122244'] as $phone) {
            if (User::withTrashed()->where('phone', $phone)->exists()) {
                throw new RuntimeException("Phone $phone is already used by a real account; demo data not installed.");
            }
        }

        // Demo actions must not e-mail / SMS / WhatsApp anyone.
        Notification::fake();
        app()->instance(CustomerNotifier::class, new class extends CustomerNotifier
        {
            public function __construct() {}

            public function notify(Booking $booking, string $event, array $extra = []): void {}
        });
        $enquiryIds = [];

        DB::transaction(function () use ($admin, $passwords, $withInvoice, $suffix, &$enquiryIds) {
            $owner = $this->onboarding->register(['business_name' => 'Shiv Travels'.$suffix, 'city' => 'Ahmedabad', 'state' => 'Gujarat', 'name' => 'Ramesh Patel', 'email' => self::ACTIVE_EMAIL, 'phone' => '9876500001', 'password' => $passwords['owner']]);
            $tenant = $owner->tenant;
            $tenant->forceFill(['address_line' => 'CG Road, Navrangpura', 'pincode' => '380009', 'legal_name' => 'Shiv Travels'.$suffix, 'gstin' => '24ABCDE1234F1Z5', 'pan' => 'ABCDE1234F', 'business_type' => BusinessType::Both, 'marketplace_enabled' => true,
                // Sample phone numbers may belong to real people: trying out a booking must never message them.
                'settings' => ['notify_customers' => false, 'upi_id' => 'shivtravels@demo', 'online_advance_percent' => 20] + ($tenant->settings ?? [])])->save();
            foreach (['Ahmedabad', 'Gandhinagar', 'Vadodara'] as $city) {
                $row = new TenantServiceCity(['city' => $city]);
                $row->tenant_id = $tenant->id;
                $row->save();
            }
            $this->tenants->approve($tenant, $admin);

            $this->subscriptions->activate($tenant, SubscriptionPlan::where('code', 'growth')->firstOrFail(), 'yearly', 'now', $admin,
                $withInvoice ? ['amount' => 14990, 'method' => 'upi', 'reference' => 'UPI-DEMO-1001'] : null, 'Demo data');

            $ticket = $this->support->open($tenant, $owner, 'How do I add my Innova Crysta?', TicketCategory::Technical, TicketPriority::Normal, 'I want to add a 7-seater to my fleet. Where do I do that?');
            $this->support->reply($ticket, $admin, 'Hi Ramesh! Go to Fleet → Vehicles → Add vehicle and choose the MUV category for the Crysta.');

            $this->context->runAs($tenant, function () use ($owner, $tenant, $passwords) {
                $cat = fn ($slug) => VehicleCategory::whereNull('tenant_id')->where('slug', $slug)->value('id');
                $branch = Branch::create(['name' => 'Ahmedabad HO', 'code' => 'AMD', 'city' => 'Ahmedabad', 'is_head_office' => true, 'is_active' => true]);
                foreach ([
                    ['GJ01AB1234', 'sedan', 'Maruti Suzuki', 'Dzire', 2023, 'cng', 4, 'active', true, 9],
                    ['GJ01CD5678', 'muv', 'Toyota', 'Innova Crysta', 2022, 'diesel', 7, 'active', true, 120],
                    ['GJ18EF9012', 'suv', 'Mahindra', 'XUV700', 2024, 'diesel', 7, 'maintenance', false, 300],
                ] as [$reg, $c, $make, $model, $year, $fuel, $seats, $status, $avail, $insDays]) {
                    $v = Vehicle::create([
                        'registration_number' => $reg, 'vehicle_category_id' => $cat($c), 'branch_id' => $branch->id, 'make' => $make, 'model' => $model, 'year' => $year,
                        'fuel_type' => $fuel, 'seats' => $seats, 'is_ac' => true, 'ownership' => 'owned', 'status' => $status, 'is_available' => $avail,
                        'insurance_expiry' => now()->addDays($insDays), 'permit_expiry' => now()->addMonths(8), 'fitness_expiry' => now()->addMonths(14), 'puc_expiry' => now()->addMonths(4), 'odometer_km' => 42000,
                    ]);
                    $e = new VehicleExpense(['vehicle_id' => $v->id, 'expense_date' => now()->subDays(2), 'category' => 'fuel', 'amount' => 2400, 'payment_method' => 'upi']);
                    $e->recorded_by = $owner->id;
                    $e->save();
                }
                $m = new VehicleMaintenance(['vehicle_id' => Vehicle::where('registration_number', 'GJ18EF9012')->value('id'), 'service_date' => now()->subDay(), 'type' => 'repair', 'description' => 'Clutch plate replacement', 'cost' => 4500, 'odometer_km' => 42000, 'vendor' => 'Mahindra Service, SG Highway']);
                $m->recorded_by = $owner->id;
                $m->save();

                $this->drivers->create($tenant, ['name' => 'Suresh Yadav', 'phone' => '9811122233', 'licence_number' => 'GJ0120190012345', 'licence_type' => 'LMV-TR', 'licence_expiry' => now()->addDays(20), 'pay_type' => 'monthly', 'pay_amount' => 18000, 'status' => 'active', 'is_available' => true, 'branch_id' => $branch->id, 'joined_on' => now()->subYear()], $passwords['driver']);
                $this->drivers->create($tenant, ['name' => 'Mahesh Thakor', 'phone' => '9811122244', 'licence_number' => 'GJ0120180098765', 'licence_type' => 'LMV-TR', 'licence_expiry' => now()->addYears(4), 'pay_type' => 'per_trip', 'pay_amount' => 600, 'status' => 'active', 'is_available' => true, 'branch_id' => $branch->id], null);
            });

            // Demo bookings across the workflow.
            $this->context->runAs($tenant, function () use ($tenant, $owner) {
                $bookings = app(BookingService::class);
                $sedan = VehicleCategory::whereNull('tenant_id')->where('slug', 'sedan')->value('id');
                $muv = VehicleCategory::whereNull('tenant_id')->where('slug', 'muv')->value('id');
                $mk = fn (array $d, array $fare = []) => $bookings->create($tenant, $d + ['passengers' => 2, 'source' => 'phone'], [], $fare, $owner, (string) Str::uuid());

                $mk(['type' => 'outstation_oneway', 'vehicle_category_id' => $sedan, 'customer_name' => 'Priya Shah', 'customer_phone' => '9825012345', 'pickup_address' => 'Ahmedabad, Navrangpura', 'drop_address' => 'Udaipur, City Palace', 'pickup_at' => now()->addDays(3)->setTime(7, 0), 'distance_km' => 262], ['tolls' => 320]);

                $assigned = $mk(['type' => 'airport', 'vehicle_category_id' => $sedan, 'customer_name' => 'Arjun Mehta', 'customer_phone' => '9898012345', 'pickup_address' => 'SVPI Airport T2', 'drop_address' => 'Gandhinagar Sector 21', 'pickup_at' => now()->addDay()->setTime(6, 30), 'distance_km' => 24], ['parking' => 90]);
                $bookings->confirm($assigned, $owner);
                $bookings->recordPayment($assigned, 'advance', 200, 'upi', 'UPI-DEMO-2001', $owner);
                $bookings->assign($assigned, Vehicle::where('registration_number', 'GJ01AB1234')->value('id'), Driver::where('phone', '9811122233')->value('id'), $owner);

                $done = $mk(['type' => 'outstation_round', 'vehicle_category_id' => $muv, 'customer_name' => 'Kiran Desai', 'customer_phone' => '9712012345', 'pickup_address' => 'Vadodara', 'drop_address' => 'Statue of Unity', 'pickup_at' => now()->addMinutes(5), 'return_at' => now()->addHours(12), 'distance_km' => 190, 'passengers' => 6], ['tolls' => 250]);
                $bookings->confirm($done, $owner);
                $res = $bookings->assign($done, Vehicle::where('registration_number', 'GJ01CD5678')->value('id'), Driver::where('phone', '9811122244')->value('id'), $owner);
                $bookings->start($done->refresh(), $res['otp'], 42000, $owner);
                $bookings->complete($done->refresh(), 42210, ['tolls' => 250, 'parking' => 100], $owner);
                $bookings->recordPayment($done->refresh(), 'balance', (float) $done->fresh()->final_total, 'cash', null, $owner);

                // Finance demo: GST invoice, a business expense and a driver payout.
                app(InvoiceService::class)->issue($done->refresh(), $owner, ['name' => 'Kiran Desai']);
                $exp = new Expense(['expense_date' => now()->startOfMonth(), 'category' => 'rent', 'amount' => 6000, 'payment_method' => 'bank_transfer', 'notes' => 'Office rent']);
                $exp->recorded_by = $owner->id;
                $exp->save();
                app(DriverEarningsService::class)->settle(Driver::where('phone', '9811122244')->firstOrFail(), now()->startOfMonth(), now(), 600, 0, 'upi', 'UPI-DEMO-3001', 'Demo payout', $owner);
            });

            $this->context->runAs($tenant, fn () => app(DemoHistoryBuilder::class)->build($tenant, $owner));

            $this->onboarding->register(['business_name' => 'Ganesh Cabs'.$suffix, 'city' => 'Pune', 'state' => 'Maharashtra', 'name' => 'Sunil Joshi', 'email' => self::PENDING_EMAIL, 'phone' => '9876500002', 'password' => $passwords['owner']]);

            foreach ([
                ['Priya Shah', '9825012345', 'enquiry', 'Fare quote: Outstation one-way', "Trip: Outstation one-way\nPickup: Ahmedabad\nDrop: Udaipur\nDate: ".now()->addDays(3)->toDateString()],
                ['Arjun Mehta', '9898012345', 'enquiry', 'Fare quote: Airport pickup / drop', "Trip: Airport pickup / drop\nPickup: SVPI Airport\nDrop: Gandhinagar\nDate: ".now()->addDay()->toDateString()],
                ['Kiran Desai', '9712012345', 'partner', 'Fleet of 12 cars', 'We run 12 cars in Vadodara. Please share a demo.'],
            ] as [$name, $phone, $type, $subject, $message]) {
                $enquiryIds[] = ContactMessage::create(['name' => $name.$suffix, 'phone' => $phone, 'type' => $type, 'subject' => $subject, 'message' => $message])->id;
            }
        });

        PlatformSetting::setValue(self::MARKER, json_encode(['enquiries' => $enquiryIds, 'installed_at' => now()->toIso8601String()]));

        return [
            'Operator (active, Growth plan)' => self::ACTIVE_EMAIL.' / '.$passwords['owner'],
            'Operator (pending approval)' => self::PENDING_EMAIL.' / '.$passwords['owner'],
            'Driver app' => '9811122233 / '.$passwords['driver'],
        ];
    }

    /** Demo owner / driver for the public one-click demo; null while the demo is missing or not usable. */
    public function user(string $role): ?User
    {
        $tenant = Tenant::query()->where('email', self::ACTIVE_EMAIL)->first();
        if (! $tenant || ! $tenant->isActive() || ! $tenant->usableSubscription()) {
            return null;
        }
        $user = User::query()->where('tenant_id', $tenant->id)->where(...$role === 'driver' ? ['phone', self::DRIVER_PHONE] : ['email', self::ACTIVE_EMAIL])->first();

        return $user?->isActive() ? $user : null;
    }

    /** Whether the public site should offer the live demo (installed and its subscription still usable). Cached: every public page asks. */
    public function available(): bool
    {
        return (bool) Cache::remember(self::AVAILABLE_KEY, now()->addMinutes(10), fn () => $this->user('owner') !== null);
    }

    /** Permanently removes the demo tenants and everything that belongs to them. */
    public function remove(): int
    {
        $tenantIds = Tenant::withTrashed()->whereIn('email', [self::ACTIVE_EMAIL, self::PENDING_EMAIL])->pluck('id');

        DB::transaction(function () use ($tenantIds) {
            $this->context->runWithoutScope(function () use ($tenantIds) {
                DB::table('marketplace_leads')->where('customer_phone', DemoHistoryBuilder::LEAD_PHONE)
                    ->whereIn('id', DB::table('marketplace_lead_offers')->whereIn('tenant_id', $tenantIds)->pluck('marketplace_lead_id'))->delete();
                foreach (['booking_reviews', 'vehicle_inspections', 'fleet_part_movements', 'fleet_parts', 'vehicle_incidents', 'vehicle_owner_payouts', 'marketplace_lead_offers', 'tenant_service_cities'] as $table) {
                    DB::table($table)->whereIn('tenant_id', $tenantIds)->delete();
                }
                foreach ([FleetDocument::class, VehicleExpense::class, VehicleMaintenance::class, SubscriptionPayment::class] as $model) {
                    $model::withoutGlobalScopes()->whereIn('tenant_id', $tenantIds)->delete();
                }
                DB::table('payment_orders')->whereIn('tenant_id', $tenantIds)->delete();
                DB::table('contract_payments')->whereIn('tenant_id', $tenantIds)->update(['reverses_id' => null]);
                DB::table('contract_payments')->whereIn('tenant_id', $tenantIds)->delete();
                DB::table('vehicle_day_logs')->whereIn('tenant_id', $tenantIds)->delete();
                DB::table('invoice_items')->whereIn('tenant_id', $tenantIds)->delete();
                DB::table('invoices')->whereIn('tenant_id', $tenantIds)->update(['credit_note_for' => null]);
                foreach (['invoices', 'contract_vehicles', 'contracts', 'client_companies', 'expenses', 'driver_settlements', 'driver_cash_deposits', 'payments', 'trips', 'booking_status_logs', 'booking_quotations', 'booking_stops', 'bookings', 'fare_rules', 'departments', 'vehicle_loans'] as $table) {
                    DB::table($table)->whereIn('tenant_id', $tenantIds)->delete();
                }
                Driver::withoutGlobalScopes()->withTrashed()->whereIn('tenant_id', $tenantIds)->forceDelete();
                Vehicle::withoutGlobalScopes()->withTrashed()->whereIn('tenant_id', $tenantIds)->forceDelete();
                SupportTicket::withoutGlobalScopes()->whereIn('tenant_id', $tenantIds)->delete();
                DB::table('subscriptions')->whereIn('tenant_id', $tenantIds)->update(['superseded_by' => null]);
                DB::table('subscriptions')->whereIn('tenant_id', $tenantIds)->delete();
                DB::table('tenant_documents')->whereIn('tenant_id', $tenantIds)->delete();
                User::withTrashed()->whereIn('tenant_id', $tenantIds)->update(['branch_id' => null]);
                Branch::withoutGlobalScopes()->withTrashed()->whereIn('tenant_id', $tenantIds)->forceDelete();
                DB::table('tenants')->whereIn('id', $tenantIds)->update(['approved_by' => null]);
                User::withTrashed()->whereIn('tenant_id', $tenantIds)->forceDelete();
                Tenant::withTrashed()->whereIn('id', $tenantIds)->forceDelete();
            });

            User::withTrashed()->where('email', self::CUSTOMER_EMAIL)->forceDelete();

            $marker = json_decode((string) PlatformSetting::getValue(self::MARKER), true) ?: [];
            ContactMessage::whereIn('id', $marker['enquiries'] ?? [])->delete();
            PlatformSetting::setValue(self::MARKER, null);
        });

        Cache::forget(self::AVAILABLE_KEY);

        return $tenantIds->count();
    }
}
