<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingReview;
use App\Models\Branch;
use App\Models\Department;
use App\Models\Driver;
use App\Models\MarketplaceLead;
use App\Models\MarketplaceLeadOffer;
use App\Models\Tenant;
use App\Models\TenantServiceCity;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Models\VehicleExpense;
use App\Models\VehicleMaintenance;
use App\Services\Booking\BookingService;
use App\Services\Contracts\ContractService;
use App\Services\Contracts\DayLogService;
use App\Support\FleetOptions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Gives the demo operator a believable last month (bookings, fleet trips, fuel, tyres, loan…), so the dashboards and
 * reports of the live demo are not empty. Runs inside the demo tenant's context with notifications already silenced.
 */
class DemoHistoryBuilder
{
    private const DAYS = 30;

    private const CUSTOMERS = ['Neha Joshi', 'Amit Trivedi', 'Pooja Rana', 'Imran Shaikh', 'Kavita Nair', 'Rohit Verma', 'Sonal Dave', 'Harsh Vyas', 'Meera Iyer', 'Vikram Singh', 'Farah Khan', 'Deepak Rathod'];

    /** [type, pickup, drop, km, tolls] */
    private const ROUTES = [
        ['outstation_oneway', 'Ahmedabad, Satellite', 'Vadodara, Alkapuri', 112, 135],
        ['outstation_oneway', 'Ahmedabad, Maninagar', 'Rajkot, Race Course', 216, 210],
        ['outstation_oneway', 'Ahmedabad, Bopal', 'Surat, Adajan', 265, 380],
        ['airport', 'Ahmedabad Airport T1', 'Bodakdev', 16, 0],
        ['airport', 'Gandhinagar Sector 11', 'Ahmedabad Airport T2', 22, 0],
        ['local', 'Navrangpura', 'Science City', 13, 0],
        ['railway', 'Kalupur Railway Station', 'Prahlad Nagar', 12, 0],
        ['outstation_oneway', 'Ahmedabad, CG Road', 'Mount Abu', 225, 165],
    ];

    /** Marks the sample marketplace request, so remove() can find it. */
    public const LEAD_PHONE = '9000000000';

    public function __construct(
        private BookingService $bookings,
        private FleetTripService $fleetTrips,
        private FleetPartService $parts,
        private VehicleIncidentService $incidents,
        private VehicleLoanService $loans,
        private VehicleInspectionService $inspections,
        private DriverService $drivers,
    ) {}

    public function build(Tenant $tenant, User $owner): void
    {
        $frozen = Carbon::getTestNow();
        $now = now();
        try {
            $this->fleet($tenant);
            $this->month($tenant, $owner, $now);
            Carbon::setTestNow($now);
            $this->upcoming($tenant, $owner);
            $this->extras($owner);
            $this->companyContract($tenant, $owner);
        } finally {
            Carbon::setTestNow($frozen);
        }
    }

    private function fleet(Tenant $tenant): void
    {
        $branch = Branch::query()->where('code', 'AMD')->value('id');
        $base = ['branch_id' => $branch, 'is_ac' => true, 'status' => 'active', 'is_available' => true, 'permit_expiry' => now()->addMonths(9), 'fitness_expiry' => now()->addMonths(15), 'puc_expiry' => now()->addMonths(5)];
        Vehicle::create($base + ['registration_number' => 'GJ01KL3456', 'vehicle_category_id' => $this->category('hatchback'), 'make' => 'Maruti Suzuki', 'model' => 'WagonR', 'year' => 2023, 'fuel_type' => 'cng', 'seats' => 4,
            'ownership' => 'owned', 'insurance_expiry' => now()->addDays(200), 'odometer_km' => 31000]);
        Vehicle::create($base + ['registration_number' => 'GJ27MN7788', 'vehicle_category_id' => $this->category('sedan'), 'make' => 'Hyundai', 'model' => 'Aura', 'year' => 2022, 'fuel_type' => 'cng', 'seats' => 4,
            'ownership' => 'attached', 'owner_name' => 'Jignesh Parmar', 'owner_phone' => '9811122299', 'owner_rate_type' => 'per_km', 'owner_rate' => 9, 'insurance_expiry' => now()->addDays(160), 'odometer_km' => 58000]);

        foreach ([['Imtiyaz Mansuri', '9811122255', 'GJ0120170044556'], ['Ravi Solanki', '9811122266', 'GJ0120210077889']] as [$name, $phone, $licence]) {
            if (! User::withTrashed()->where('phone', $phone)->exists()) {
                $this->drivers->create($tenant, ['name' => $name, 'phone' => $phone, 'licence_number' => $licence, 'licence_type' => 'LMV-TR', 'licence_expiry' => now()->addYears(3), 'pay_type' => 'per_trip', 'pay_amount' => 500,
                    'status' => 'active', 'is_available' => true, 'branch_id' => $branch], null);
            }
        }
    }

    private function month(Tenant $tenant, User $owner, Carbon $now): void
    {
        $vehicles = Vehicle::query()->where('status', 'active')->where('registration_number', '!=', 'GJ01CD5678')->orderBy('id')->get()->all();
        $drivers = Driver::query()->where('phone', '!=', '9811122233')->orderBy('id')->get()->all();
        $n = 0;
        for ($day = self::DAYS; $day >= 1; $day--) {
            foreach ($day % 3 === 0 ? [7, 12] : [9] as $hour) {
                [$type, $from, $to, $km, $tolls] = self::ROUTES[$n % count(self::ROUTES)];
                $vehicle = $vehicles[$n % count($vehicles)];
                $pickup = $now->copy()->subDays($day)->setTime($hour, 0);
                Carbon::setTestNow($pickup->copy()->subHours(5));
                $booking = $this->booking($tenant, $owner, $n, $type, $vehicle->vehicle_category_id, $from, $to, $km, $tolls, $pickup);
                if ($n % 11 === 10) {
                    $this->bookings->cancel($booking, 'Customer changed the plan', $owner);
                    $n++;

                    continue;
                }
                $this->bookings->confirm($booking, $owner);
                $res = $this->bookings->assign($booking, $vehicle->id, $drivers[$n % count($drivers)]->id, $owner);
                $start = (int) $vehicle->refresh()->odometer_km;
                Carbon::setTestNow($pickup->copy());
                $this->bookings->start($booking->refresh(), $res['otp'], $start, $owner);
                Carbon::setTestNow($pickup->copy()->addMinutes(20 + $km));
                $this->bookings->complete($booking->refresh(), $start + $km, ['tolls' => $tolls], $owner);
                if ($n % 9 !== 4) { // a few bills stay pending, like in real life
                    $this->bookings->recordPayment($booking->refresh(), 'balance', (string) $booking->final_total, $n % 2 ? 'upi' : 'cash', null, $owner);
                }
                if ($n % 4 === 0) {
                    BookingReview::create(['booking_id' => $booking->id, 'rating' => $n % 8 ? 4 : 5, 'comment' => $n % 8 ? 'Good car, polite driver.' : 'Driver came on time. Very clean car!']);
                }
                if ($n % 4 === 1) {
                    $litres = round(($km + 190) / 17, 1);
                    $this->expense($owner, ['vehicle_id' => $vehicle->id, 'expense_date' => now()->toDateString(), 'category' => 'fuel', 'amount' => round($litres * 92), 'litres' => $litres, 'odometer_km' => $start + $km, 'full_tank' => true, 'payment_method' => 'upi']);
                }
                $n++;
            }
        }
    }

    /** Today and the next days: one trip running, some waiting for the owner's action. */
    private function upcoming(Tenant $tenant, User $owner): void
    {
        $sedan = $this->category('sedan');
        $hatch = $this->category('hatchback');
        $vehicle = Vehicle::query()->where('registration_number', 'GJ01KL3456')->firstOrFail();
        $running = $this->booking($tenant, $owner, 50, 'local', $hatch, 'Vastrapur Lake', 'Sabarmati Ashram', 14, 0, now()->addMinutes(10));
        $this->bookings->confirm($running, $owner);
        $res = $this->bookings->assign($running, $vehicle->id, Driver::query()->where('phone', '9811122244')->value('id') ?? Driver::query()->orderByDesc('id')->value('id'), $owner);
        $this->bookings->start($running->refresh(), $res['otp'], (int) $vehicle->odometer_km, $owner);

        // The demo driver always has a trip to open (today, or tomorrow when the day is almost over).
        $at = now()->hour < 21 ? now()->addHours(2)->setMinute(0) : now()->addDay()->setTime(11, 0);
        $today = $this->booking($tenant, $owner, 54, 'airport', $sedan, 'Ahmedabad Airport T1', 'Vastrapur', 15, 0, $at);
        $this->bookings->confirm($today, $owner);
        $this->bookings->assign($today, Vehicle::query()->where('registration_number', 'GJ01AB1234')->value('id'), Driver::query()->where('phone', '9811122233')->value('id'), $owner);

        $this->bookings->confirm($this->booking($tenant, $owner, 51, 'airport', $sedan, 'Bodakdev', 'Ahmedabad Airport T2', 18, 0, now()->addDay()->setTime(17, 30)), $owner);
        $this->booking($tenant, $owner, 52, 'outstation_oneway', $sedan, 'Ahmedabad, Paldi', 'Bhavnagar', 170, 145, now()->addDays(2)->setTime(6, 0));
        $this->booking($tenant, $owner, 53, 'railway', $hatch, 'Kalupur Railway Station', 'Gota', 15, 0, now()->addDays(2)->setTime(21, 15));
    }

    private function extras(User $owner): void
    {
        $dzire = Vehicle::query()->where('registration_number', 'GJ01AB1234')->firstOrFail();
        $innova = Vehicle::query()->where('registration_number', 'GJ01CD5678')->firstOrFail();
        $suresh = Driver::query()->where('phone', '9811122233')->firstOrFail();

        $dept = Department::create(['name' => 'Airport staff pickup', 'code' => 'AIR', 'head_name' => 'Nidhi Shah', 'is_active' => true]);
        Department::create(['name' => 'Sales team', 'code' => 'SAL', 'head_name' => 'Manoj Pandya', 'is_active' => true]);
        $trip = ['vehicle_id' => $innova->id, 'driver_id' => $suresh->id, 'purpose' => 'Staff pickup and drop', 'department_id' => $dept->id, 'requested_by' => 'Nidhi Shah', 'pickup_point' => 'Gota', 'drop_point' => 'GIFT City', 'passengers' => 5];
        $now = now();
        foreach ([6, 4, 2] as $d) {
            $start = $now->copy()->subDays($d)->setTime(8, 0);
            Carbon::setTestNow($start->copy()->subHour());
            $t = $this->fleetTrips->create($trip + ['start_at' => $start, 'end_at' => $start->copy()->addHours(3)], $owner);
            $km = (int) $innova->refresh()->odometer_km;
            Carbon::setTestNow($start->copy());
            $this->fleetTrips->start($t, $km, $owner);
            Carbon::setTestNow($start->copy()->addHours(2));
            $this->fleetTrips->complete($t, $km + 46, $owner);
        }
        Carbon::setTestNow($now);
        $this->fleetTrips->create($trip + ['start_at' => $now->copy()->addDays(2)->setTime(8, 0), 'end_at' => $now->copy()->addDays(2)->setTime(11, 0)], $owner);

        $imtiyaz = Driver::query()->where('phone', '9811122255')->value('id');
        $later = $now->copy()->addHours(3)->startOfHour();
        $this->fleetTrips->create(['driver_id' => $imtiyaz, 'purpose' => 'Client visit', 'start_at' => $later, 'end_at' => $later->copy()->addHours(2), 'drop_point' => 'SG Highway'] + $trip, $owner);

        foreach (['FL', 'FR'] as $i => $pos) {
            $part = $this->parts->create(['type' => 'tyre', 'brand' => 'MRF', 'model' => 'ZLX 165/80 R14', 'serial_number' => 'MRF-DEMO-'.(101 + $i), 'purchase_date' => now()->subMonths(4)->toDateString(), 'cost' => 4200, 'vendor' => 'Shree Tyres', 'warranty_until' => now()->addYears(2)->toDateString()], $owner);
            $this->parts->fit($part, $dzire, $pos, (int) $dzire->refresh()->odometer_km, now()->toDateString(), $owner);
        }
        $this->parts->create(['type' => 'battery', 'brand' => 'Exide', 'model' => 'Mileage 45Ah', 'serial_number' => 'EX-DEMO-1', 'purchase_date' => now()->subMonth()->toDateString(), 'cost' => 5100, 'vendor' => 'City Battery', 'warranty_until' => now()->addMonths(35)->toDateString()], $owner);

        $this->incidents->create(['vehicle_id' => $dzire->id, 'type' => 'challan', 'occurred_on' => now()->subDays(5)->toDateString(), 'place' => 'SG Highway', 'reference' => 'GJ-DEMO-7781', 'description' => 'Over-speeding challan', 'amount' => 1000], null, $owner);
        $this->loans->create(['vehicle_id' => $innova->id, 'lender' => 'HDFC Bank', 'account_number' => 'DEMO-4451', 'principal' => 900000, 'interest_rate' => 9.5, 'tenure_months' => 48, 'first_emi_date' => now()->addDays(6)->toDateString()], $owner);

        $items = array_fill_keys(array_keys(FleetOptions::inspectionItems()), 'ok');
        $this->inspections->submit($suresh, $innova->refresh(), ['wipers' => 'issue'] + $items, (int) $innova->odometer_km, 'Left wiper is not cleaning properly.', null, $owner);

        $service = new VehicleMaintenance(['vehicle_id' => $dzire->id, 'service_date' => now()->subDays(20)->toDateString(), 'type' => 'service', 'description' => 'Engine oil and filter change', 'cost' => 3200, 'odometer_km' => 42000, 'vendor' => 'Maruti Service, Naroda', 'next_service_date' => now()->addDays(10)->toDateString()]);
        $service->recorded_by = $owner->id;
        $service->save();

        $this->marketplaceRequest($dzire->vehicle_category_id);
    }

    /** A jeep and a tipper with a (made-up) mine since last month; last month is ready to bill and today is left for the driver. */
    public function companyContract(Tenant $tenant, User $owner): void
    {
        $branch = Branch::query()->where('code', 'AMD')->value('id');
        $base = ['branch_id' => $branch, 'vehicle_category_id' => VehicleCategory::heavyFor($tenant->id)->id, 'is_ac' => false, 'status' => 'active', 'is_available' => true, 'fuel_type' => 'diesel', 'ownership' => 'owned', 'seats' => 2,
            'insurance_expiry' => now()->addMonths(7), 'permit_expiry' => now()->addMonths(8), 'fitness_expiry' => now()->addMonths(10), 'puc_expiry' => now()->addMonths(4)];
        $jeep = Vehicle::create(['registration_number' => 'GJ01ZC2020', 'vehicle_type' => 'suv', 'vehicle_category_id' => $this->category('suv'), 'seats' => 7, 'make' => 'Mahindra', 'model' => 'Bolero Camper', 'year' => 2024, 'odometer_km' => 24000] + $base);
        $tipper = Vehicle::create(['registration_number' => 'GJ01ZT4545', 'vehicle_type' => 'tipper', 'make' => 'Tata', 'model' => 'Signa 2823', 'year' => 2023] + $base);
        $suresh = Driver::query()->where('phone', '9811122233')->value('id');

        $start = today()->subMonthNoOverflow()->startOfMonth();
        $contract = app(ContractService::class)->create(
            ['site' => 'Block 2 mine', 'work_order_no' => 'WO/DEMO/118', 'starts_on' => $start->toDateString(), 'ends_on' => $start->copy()->addMonths(11)->endOfMonth()->toDateString(), 'gst_mode' => filled($tenant->gstin) ? 'charge' : 'none', 'gst_percent' => filled($tenant->gstin) ? 18 : 0, 'tds_percent' => 2, 'payment_days' => 30],
            ['name' => 'Sample Coal Mines Ltd', 'state' => 'Gujarat', 'contact_name' => 'Transport office', 'address' => 'Mine office, Block 2'],
            [['vehicle_id' => $jeep->id, 'driver_id' => $suresh, 'rate_type' => 'monthly', 'rate' => 45000, 'meter_unit' => 'km', 'included_units' => 3000, 'extra_rate' => 9, 'idle_paid' => true, 'only_here' => true],
                ['vehicle_id' => $tipper->id, 'driver_id' => Driver::query()->where('phone', '9811122255')->value('id'), 'rate_type' => 'hour', 'rate' => 1250, 'included_units' => 200, 'only_here' => true]],
            $owner
        );
        foreach ([[$jeep, 9, 42, 3900], [$tipper, 8, 180, 16700], [$tipper, 20, 175, 16200], [$jeep, 22, 45, 4150]] as [$vehicle, $ago, $litres, $amount]) {
            $fuel = new VehicleExpense(['vehicle_id' => $vehicle->id, 'expense_date' => today()->subDays($ago)->toDateString(), 'category' => 'fuel', 'amount' => $amount, 'litres' => $litres]);
            $fuel->recorded_by = $owner->id;
            $fuel->save();
        }
        $logs = app(DayLogService::class);
        foreach ($contract->vehicles as $i => $row) {
            $row->setRelation('contract', $contract);
            $meter = $i === 0 ? 24000.0 : 3150.0;
            for ($d = $start->copy(), $n = $i * 5; $d->lt(today()); $d->addDay(), $n++) {
                $status = $n % 13 === 9 ? 'breakdown' : ($d->isSunday() ? 'idle' : 'worked');
                $day = ['status' => $status, 'remarks' => $status === 'breakdown' ? 'Tyre work' : null];
                if ($status === 'worked') {
                    $end = $meter + ($i === 0 ? 105 + ($n * 7) % 30 : 8 + ($n % 5) / 2);
                    $day += ['meter_start' => $meter, 'meter_end' => $end];
                    $meter = $end;
                }
                $logs->save($row, $d, $day, $owner);
            }
        }
    }

    /** One open request, offered only to the demo operator (never sent to real operators). */
    private function marketplaceRequest(int $category): void
    {
        $pickup = now()->addDays(3)->setTime(7, 0);
        $lead = new MarketplaceLead([
            'customer_name' => 'Deepa Nair', 'customer_phone' => self::LEAD_PHONE, 'type' => 'outstation_oneway', 'vehicle_category_id' => $category,
            'from_city' => 'Ahmedabad', 'to_city' => 'Udaipur', 'pickup_address' => 'Ahmedabad, Maninagar', 'drop_address' => 'Udaipur', 'pickup_at' => $pickup, 'passengers' => 3, 'distance_km' => 262,
        ]);
        $lead->forceFill(['token' => Str::random(40), 'city_key' => TenantServiceCity::key('Ahmedabad'), 'status' => 'open', 'expires_at' => $pickup->copy()->subHours(2)])->save();
        MarketplaceLeadOffer::create(['marketplace_lead_id' => $lead->id, 'status' => 'pending', 'estimate' => 3891]);
    }

    private function booking(Tenant $tenant, User $owner, int $n, string $type, int $category, string $from, string $to, int $km, int $tolls, Carbon $pickup): Booking
    {
        return $this->bookings->create($tenant, [
            'type' => $type, 'vehicle_category_id' => $category, 'customer_name' => self::CUSTOMERS[$n % count(self::CUSTOMERS)], 'customer_phone' => '90000000'.sprintf('%02d', $n % 90 + 10),
            'pickup_address' => $from, 'drop_address' => $to, 'pickup_at' => $pickup, 'distance_km' => $km, 'passengers' => 2, 'source' => $n % 3 ? 'phone' : 'website',
        ], [], ['tolls' => $tolls], $owner, (string) Str::uuid());
    }

    private function expense(User $owner, array $data): void
    {
        $e = new VehicleExpense($data);
        $e->recorded_by = $owner->id;
        $e->save();
    }

    private function category(string $slug): int
    {
        return (int) VehicleCategory::query()->whereNull('tenant_id')->where('slug', $slug)->value('id');
    }
}
