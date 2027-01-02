<?php

namespace Tests\Feature;

use App\Enums\BusinessType;
use App\Models\ClientCompany;
use App\Models\Contract;
use App\Models\ContractPayment;
use App\Models\ContractVehicle;
use App\Models\Driver;
use App\Models\Invoice;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Models\VehicleDayLog;
use App\Services\Contracts\ContractBillingService;
use App\Services\Contracts\ContractService;
use App\Services\Contracts\DayLogService;
use App\Services\DriverService;
use App\Services\Finance\ReportService;
use App\Services\FleetExpiryService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CompanyContractTest extends TestCase
{
    private Tenant $tenant;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-02-03 10:00:00'); // January (31 days) is finished
        $this->tenant = Tenant::factory()->businessType(BusinessType::Fleet)->create(['state' => 'Madhya Pradesh', 'gstin' => '23ABCDE1234F1Z5']);
        $this->owner = $this->owner($this->tenant);
    }

    private function ctx(\Closure $fn, ?Tenant $t = null)
    {
        return app(TenantContext::class)->runAs($t ?? $this->tenant, $fn);
    }

    private function vehicle(string $reg = 'MP66AB1234', ?Tenant $t = null): Vehicle
    {
        return $this->ctx(fn () => Vehicle::create(['registration_number' => $reg, 'vehicle_category_id' => VehicleCategory::where('slug', 'suv')->value('id'), 'vehicle_type' => 'suv', 'make' => 'Mahindra', 'model' => 'Bolero',
            'fuel_type' => 'diesel', 'seats' => 7, 'ownership' => 'owned', 'status' => 'active', 'is_available' => true, 'odometer_km' => 1000]), $t);
    }

    /** @return array{0: Driver, 1: User} */
    private function driver(string $phone = '9811122233'): array
    {
        return $this->ctx(function () use ($phone) {
            $d = Driver::create(['name' => 'Ramesh', 'phone' => $phone, 'licence_number' => 'MP6620190'.substr($phone, -5), 'licence_expiry' => now()->addYears(2), 'pay_type' => 'monthly', 'pay_amount' => 15000, 'status' => 'active', 'is_available' => true]);

            return [$d->fresh(), app(DriverService::class)->enableAppAccess($d, 'drive1234')];
        });
    }

    /** @param list<array<string, mixed>> $rows */
    private function contract(array $rows, array $o = [], array $company = []): Contract
    {
        return $this->ctx(fn () => app(ContractService::class)->create($o + ['starts_on' => '2027-01-01', 'gst_mode' => 'charge', 'gst_percent' => 18, 'tds_percent' => 2, 'payment_days' => 30],
            $company + ['name' => 'NCL', 'state' => 'Madhya Pradesh'], $rows, $this->owner)->load('vehicles.vehicle'));
    }

    private function log(ContractVehicle $row, string $date, string $status = 'worked', array $o = []): VehicleDayLog
    {
        return $this->ctx(fn () => app(DayLogService::class)->save($row->load('contract'), Carbon::parse($date), $o + ['status' => $status], $this->owner));
    }

    private function preview(Contract $c, string $from = '2027-01-01', string $to = '2027-01-31', array $adj = []): object
    {
        return $this->ctx(fn () => app(ContractBillingService::class)->preview($c->fresh(), Carbon::parse($from), Carbon::parse($to), $adj));
    }

    public function test_owner_writes_a_contract_with_a_new_company_and_two_vehicles(): void
    {
        [$d] = $this->driver();
        $a = $this->vehicle();
        $b = $this->vehicle('MP66HA9999');
        $this->actingAs($this->owner)->get(route('operator.contracts.index'))->assertOk()->assertSee('Write the first contract');
        $this->get(route('operator.contracts.create'))->assertOk()->assertSee('Company name');

        $this->post(route('operator.contracts.store'), [
            'company_name' => 'Northern Coalfields', 'state' => 'mp', 'gstin' => '23aaacn1234a1zq', 'site' => 'Jayant', 'work_order_no' => 'WO/12', 'starts_on' => '2027-01-01',
            'gst_mode' => 'charge', 'gst_percent' => 18, 'tds_percent' => 2, 'payment_days' => 45,
            'vehicles' => [
                ['vehicle_id' => $a->id, 'driver_id' => $d->id, 'rate_type' => 'monthly', 'rate' => 45000, 'meter_unit' => 'km', 'included_units' => 3000, 'extra_rate' => 9, 'idle_paid' => 1, 'only_here' => 1],
                ['vehicle_id' => $b->id, 'rate_type' => 'hour', 'rate' => 1200, 'meter_unit' => 'none'],
            ],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $c = $this->ctx(fn () => Contract::with('company', 'vehicles')->first());
        $this->assertSame(['Madhya Pradesh', '23AAACN1234A1ZQ', 2], [$c->company->state, $c->company->gstin, $c->vehicles->count()]);
        $this->assertSame('hour', $c->vehicles[1]->meter_unit); // follows the rate
        $this->assertFalse($a->fresh()->is_available);
        $this->assertTrue($b->fresh()->is_available);
        $this->get(route('operator.contracts.show', $c))->assertOk()->assertSee('MP 66 AB 1234')->assertSee('Now make the bill');
        $this->get(route('operator.contracts.index'))->assertOk()->assertSee('Northern Coalfields');
        $this->get(route('operator.contracts.edit', $c))->assertOk();
        $this->get(route('operator.dashboard'))->assertOk()->assertSee('Vehicles with companies');

        $this->post(route('operator.contracts.store'), ['company_name' => 'एनसीएल', 'state' => 'Delhi', 'starts_on' => '2027-01-01', 'gst_mode' => 'none',
            'vehicles' => [['vehicle_id' => $b->id, 'rate_type' => 'day', 'rate' => 1]]])->assertSessionHasErrors('company_name'); // bills print English letters only

        // The same vehicle cannot work for two companies on the same days.
        $this->post(route('operator.contracts.store'), ['company_name' => 'NTPC', 'state' => 'Uttar Pradesh', 'starts_on' => '2027-02-01', 'gst_mode' => 'none',
            'vehicles' => [['vehicle_id' => $a->id, 'rate_type' => 'day', 'rate' => 2000]]])->assertSessionHasErrors('vehicles.0.vehicle_id');
        $this->assertSame(1, $this->ctx(fn () => ClientCompany::count()));

        $this->put(route('operator.contracts.update', $c), ['company_name' => 'Northern Coalfields', 'state' => 'Madhya Pradesh', 'starts_on' => '2027-01-01', 'site' => 'Nigahi', 'gst_mode' => 'reverse', 'gst_percent' => 5])->assertSessionHasNoErrors();
        $this->assertSame(['Nigahi', 'reverse'], [$c->fresh()->site, $c->fresh()->gst_mode]);
        $this->post(route('operator.contracts.close', $c))->assertSessionHasNoErrors();
        $this->assertSame('closed', $c->fresh()->status);
        $this->assertTrue($a->fresh()->is_available);
    }

    public function test_monthly_rate_cuts_breakdown_days_and_adds_extra_km(): void
    {
        $c = $this->contract([['vehicle_id' => $this->vehicle()->id, 'rate_type' => 'monthly', 'rate' => 31000, 'meter_unit' => 'km', 'included_units' => 310, 'extra_rate' => 10]]);
        $row = $c->vehicles[0];
        $this->log($row, '2027-01-01', o: ['meter_start' => 1000, 'meter_end' => 1200]);
        $this->log($row, '2027-01-02', o: ['meter_end' => 1400]); // start comes from the last evening
        $this->log($row, '2027-01-03', 'idle');
        $this->log($row, '2027-01-04', 'breakdown');
        $p = $this->preview($c);
        // 31000 − 1000 (1 breakdown day) + (400 − 300 free for 30 payable days) × 10
        $this->assertSame(['31000.00', '-1000.00', '1000.00'], array_column($p->lines, 'amount'));
        $this->assertSame(['31000.00', '5580.00', '2790.00', '2790.00', '0.00', '36580.00'], [$p->taxable, $p->gst, $p->cgst, $p->sgst, $p->igst, $p->total]);
        $this->assertSame([27, '620.00'], [$p->missing, $p->tds]);
        $this->assertSame(1400, (int) $row->vehicle->fresh()->odometer_km);

        // Vehicle joined on the 11th: only 21 of 31 days.
        $row->update(['starts_on' => '2027-01-11']);
        $this->assertSame('21000.00', $this->preview($c)->taxable);
    }

    public function test_day_hour_ton_and_minimum_rates(): void
    {
        $c = $this->contract([
            ['vehicle_id' => $this->vehicle('MP66AA0001')->id, 'rate_type' => 'day', 'rate' => 2500, 'idle_paid' => false],
            ['vehicle_id' => $this->vehicle('MP66AA0002')->id, 'rate_type' => 'hour', 'rate' => 1100.50],
            ['vehicle_id' => $this->vehicle('MP66AA0003')->id, 'rate_type' => 'ton', 'rate' => 95],
            ['vehicle_id' => $this->vehicle('MP66AA0004')->id, 'rate_type' => 'km', 'rate' => 20, 'included_units' => 3000],
        ], company: ['state' => 'Uttar Pradesh']);
        [$day, $hour, $ton, $km] = $c->vehicles->all();
        $this->log($day, '2027-01-05');
        $this->log($day, '2027-01-06', 'idle');
        $this->log($hour, '2027-01-05', o: ['meter_start' => 500.5, 'meter_end' => 508.0]);
        $this->log($ton, '2027-01-05', o: ['quantity' => 22.5]);
        $this->log($ton, '2027-01-06', o: ['quantity' => 20]);
        $this->log($km, '2027-01-05', o: ['meter_start' => 10, 'meter_end' => 210]);
        $p = $this->preview($c, adj: [['label' => 'Diesel by company', 'amount' => '-1000']]);
        $this->assertSame(['2500.00', '8253.75', '4037.50', '60000.00', '-1000.00'], array_column($p->lines, 'amount'));
        $this->assertTrue($p->inter_state);
        $this->assertSame(['0.00', $p->gst], [$p->cgst, $p->igst]);
        $this->assertStringContainsString('minimum; actual 200', $p->lines[3]['description']);

        // Same state: CGST and SGST are equal to the paisa.
        $c->company->update(['state' => 'Madhya Pradesh']);
        $same = $this->preview($c, adj: [['label' => 'x', 'amount' => '0.49']]);
        $this->assertSame($same->cgst, $same->sgst);
        $this->assertSame('0.00', $same->igst);
    }

    public function test_bill_is_issued_once_locks_the_days_and_can_be_cancelled(): void
    {
        $c = $this->contract([['vehicle_id' => $this->vehicle()->id, 'rate_type' => 'day', 'rate' => 3000]], ['work_order_no' => 'WO-77']);
        $row = $c->vehicles[0];
        $this->log($row, '2027-01-10');
        $this->actingAs($this->owner)->get(route('operator.contracts.bills.create', $c))->assertOk()->assertSee('Make the bill')->assertSee('bank account');
        $this->post(route('operator.contracts.bank'), ['holder' => 'Shyam', 'bank_name' => 'SBI Waidhan', 'account' => '12345678901', 'account_confirmation' => '12345678901', 'ifsc' => 'sbin0001234'])->assertSessionHasNoErrors();

        $period = ['from' => '2027-01-01', 'to' => '2027-01-31'];
        $this->post(route('operator.contracts.bills.store', $c), ['from' => '2027-02-01', 'to' => '2027-02-28'])->assertSessionHasErrors('to'); // month not over
        $this->post(route('operator.contracts.bills.store', $c), $period + ['adjustments' => [['label' => 'Penalty', 'sign' => 'cut', 'amount' => 500]]])->assertSessionHasNoErrors();
        $bill = $this->ctx(fn () => Invoice::first());
        $this->assertSame(['2500.00', '2950.00', '2027-03-05'], [(string) $bill->taxable, (string) $bill->total, $bill->due_on->toDateString()]);
        $this->post(route('operator.contracts.bills.store', $c), ['from' => '2027-01-15', 'to' => '2027-02-02'])->assertSessionHasErrors('to');

        // Fleet businesses have no "Invoices" menu, but can open their contract bills.
        $this->get(route('operator.contracts.bills.show', $bill))->assertOk()->assertSee('SBIN0001234')->assertSee('WO-77')->assertSee('Tax invoice');
        $this->assertSame('application/pdf', $this->get(route('operator.contracts.bills.pdf', $bill))->assertOk()->headers->get('content-type'));
        $this->assertSame('application/pdf', $this->get(route('operator.contracts.log-sheet', [$c] + $period))->assertOk()->headers->get('content-type'));

        $this->post(route('operator.attendance.store'), ['date' => '2027-01-11', 'logs' => [$row->id => ['status' => 'worked']]])->assertSessionHasNoErrors();
        $this->assertSame(1, $this->ctx(fn () => VehicleDayLog::count())); // locked
        try {
            $this->log($row, '2027-01-11');
            $this->fail('Billed day was changed');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('already on a bill', $e->getMessage());
        }

        $this->post(route('operator.contracts.bills.cancel', $bill), ['reason' => 'Wrong days'])->assertSessionHasNoErrors();
        $this->assertSame('credited', $bill->fresh()->status);
        $note = $this->ctx(fn () => Invoice::where('type', 'credit_note')->first());
        $this->get(route('operator.contracts.bills.show', $note))->assertOk();
        $this->log($row, '2027-01-11');
        $this->post(route('operator.contracts.bills.store', $c), $period)->assertSessionHasNoErrors();
        $this->assertSame('6000.00', (string) $this->ctx(fn () => Invoice::where('type', 'invoice')->latest('id')->first())->taxable);
    }

    public function test_payment_with_tds_settles_the_bill_and_undo_opens_it_again(): void
    {
        $c = $this->contract([['vehicle_id' => $this->vehicle()->id, 'rate_type' => 'monthly', 'rate' => 50000]]);
        $bill = $this->ctx(fn () => app(ContractBillingService::class)->issue($c, Carbon::parse('2027-01-01'), Carbon::parse('2027-01-31'), [], $this->owner));
        $this->assertSame('59000.00', $bill->due());
        $this->actingAs($this->owner)->post(route('operator.contracts.bills.pay', $bill), ['amount' => 60000, 'paid_on' => '2027-02-03'])->assertSessionHasErrors('amount');
        $this->post(route('operator.contracts.bills.pay', $bill), ['amount' => 57500, 'tds' => 1000, 'deduction' => 500, 'paid_on' => '2027-02-03', 'method' => 'bank_transfer', 'reference' => 'UTR1'])->assertSessionHasNoErrors();
        $this->assertSame('0.00', $bill->fresh()->due());
        $this->post(route('operator.contracts.bills.cancel', $bill), ['reason' => 'x'])->assertSessionHasErrors('invoice');
        $this->get(route('operator.contracts.show', $c))->assertOk()->assertSee('Money received')->assertSee('UTR1');

        $s = $this->ctx(fn () => ReportService::for(Carbon::parse('2027-01-01'), Carbon::parse('2027-02-28'))->summary());
        $this->assertSame(['50000.00', '57500.00', '0.00'], [$s['revenue'], $s['collections'], $s['outstanding']]);
        $v = $this->ctx(fn () => ReportService::for(Carbon::parse('2027-01-01'), Carbon::parse('2027-01-31'))->vehicles());
        $this->assertSame('50000.00', $v->first()->revenue);

        $receipt = $this->ctx(fn () => ContractPayment::where('kind', 'receipt')->first());
        $this->post(route('operator.contracts.payments.undo', $receipt))->assertSessionHasNoErrors();
        $this->post(route('operator.contracts.payments.undo', $receipt))->assertSessionHasErrors('payment');
        $this->assertSame('57500.00', $bill->fresh()->due());
        $this->get(route('operator.contracts.index'))->assertOk()->assertSee('57,500');
        $this->get(route('operator.reports.index'))->assertOk();
    }

    public function test_reverse_charge_and_missing_own_gstin(): void
    {
        $c = $this->contract([['vehicle_id' => $this->vehicle()->id, 'rate_type' => 'monthly', 'rate' => 50000]], ['gst_mode' => 'reverse', 'gst_percent' => 5]);
        $this->assertSame('50000.00', $this->preview($c)->total);
        $this->tenant->update(['gstin' => null]);
        $bill = $this->ctx(fn () => app(ContractBillingService::class)->issue($c, Carbon::parse('2027-01-01'), Carbon::parse('2027-01-31'), [], $this->owner));
        $this->actingAs($this->owner)->get(route('operator.contracts.bills.show', $bill))->assertOk()->assertSee('payable by recipient')->assertSee('2,500.00');

        $this->post(route('operator.contracts.bills.cancel', $bill), ['reason' => 'GST'])->assertSessionHasNoErrors();
        $c->update(['gst_mode' => 'charge']);
        $this->post(route('operator.contracts.bills.store', $c), ['from' => '2027-01-01', 'to' => '2027-01-31'])->assertSessionHasErrors('to');
    }

    public function test_driver_fills_attendance_with_one_tap(): void
    {
        Storage::fake('local');
        [$d, $user] = $this->driver();
        $c = $this->contract([['vehicle_id' => $this->vehicle()->id, 'driver_id' => $d->id, 'rate_type' => 'monthly', 'rate' => 40000], ['vehicle_id' => $this->vehicle('MP66HA9999')->id, 'driver_id' => $d->id, 'rate_type' => 'hour', 'rate' => 1000]], ['starts_on' => '2027-02-02']);
        [$car, $machine] = $c->vehicles->all();
        $this->actingAs($user)->get(route('driver.home'))->assertOk()->assertSee('What did the vehicle do today?')->assertSee('02 Feb'); // yesterday is asked too

        $this->post(route('driver.day.store', $car->id), ['date' => '2027-02-03', 'status' => 'worked', 'photo' => UploadedFile::fake()->image('s.jpg')])->assertSessionHasNoErrors()->assertRedirect(route('driver.home'));
        $log = $this->ctx(fn () => VehicleDayLog::first());
        $this->assertSame([$d->id, 'worked', $user->id], [$log->driver_id, $log->status, $log->recorded_by]);
        $this->post(route('driver.day.store', $car->id), ['date' => '2027-02-03', 'status' => 'breakdown'])->assertSessionHasNoErrors(); // wrong tap corrected
        $this->assertSame(['breakdown', 1], [$log->fresh()->status, $this->ctx(fn () => VehicleDayLog::count())]);

        $post = fn (array $x) => $this->post(route('driver.day.store', $machine->id), $x + ['date' => '2027-02-03', 'status' => 'worked']);
        $post([])->assertSessionHasErrorsIn('daylog', 'meter_end');
        $post(['meter_end' => 100])->assertSessionHasErrorsIn('daylog', 'meter_start');
        $post(['meter_start' => 100, 'meter_end' => 90])->assertSessionHasErrorsIn('daylog', 'meter_end');
        $post(['meter_start' => 100, 'meter_end' => 190])->assertSessionHasErrorsIn('daylog', 'meter_end'); // 90 hours in a day
        $post(['meter_start' => 100, 'meter_end' => 108.5])->assertSessionHasNoErrors();
        $post(['date' => '2027-01-20'])->assertSessionHasErrorsIn('daylog', 'date');
        $this->get(route('driver.home'))->assertOk()->assertSee('8.5');

        // Another driver's vehicle is out of reach.
        [, $other] = $this->driver('9811122244');
        $this->actingAs($other)->post(route('driver.day.store', $car->id), ['date' => '2027-02-03', 'status' => 'worked'])->assertNotFound();
        $this->actingAs($this->owner)->get(route('operator.attendance.photo', $log))->assertOk();
    }

    public function test_office_fills_all_vehicles_on_one_page(): void
    {
        $c = $this->contract([['vehicle_id' => $this->vehicle()->id, 'rate_type' => 'monthly', 'rate' => 40000], ['vehicle_id' => $this->vehicle('MP66HA9999')->id, 'rate_type' => 'trip', 'rate' => 900]]);
        [$a, $b] = $c->vehicles->all();
        $this->actingAs($this->owner)->get(route('operator.attendance.index'))->assertOk()->assertSee('0 of 2 filled');
        $this->post(route('operator.attendance.store'), ['date' => '2027-02-03', 'logs' => [$a->id => ['status' => 'worked'], $b->id => ['status' => 'worked']]])->assertSessionHasErrors("logs.{$b->id}.quantity");
        $this->assertSame(0, $this->ctx(fn () => VehicleDayLog::count())); // all or nothing
        $this->post(route('operator.attendance.store'), ['date' => '2027-02-03', 'logs' => [$a->id => ['status' => 'idle'], $b->id => ['status' => 'worked', 'quantity' => 4]]])->assertSessionHasNoErrors();
        $this->get(route('operator.attendance.index'))->assertSee('2 of 2 filled');
        $this->delete(route('operator.contracts.vehicles.destroy', $a))->assertSessionHasErrors('vehicle');
        $this->put(route('operator.contracts.vehicles.update', $a), ['rate_type' => 'monthly', 'rate' => 42000, 'ends_on' => '2027-02-10'])->assertSessionHasNoErrors();
        $this->assertSame('42000.00', $a->fresh()->rate);
        $this->post(route('operator.contracts.vehicles.store', $c), ['vehicle_id' => $a->vehicle_id, 'rate_type' => 'day', 'rate' => 1500, 'starts_on' => '2027-02-10'])->assertSessionHasErrors('vehicle_id');
        $this->post(route('operator.contracts.vehicles.store', $c), ['vehicle_id' => $a->vehicle_id, 'rate_type' => 'day', 'rate' => 1500, 'starts_on' => '2027-02-11'])->assertSessionHasNoErrors();
    }

    public function test_other_business_and_staff_without_permission_cannot_open_contracts(): void
    {
        $c = $this->contract([['vehicle_id' => $this->vehicle()->id, 'rate_type' => 'monthly', 'rate' => 50000]]);
        $bill = $this->ctx(fn () => app(ContractBillingService::class)->issue($c, Carbon::parse('2027-01-01'), Carbon::parse('2027-01-31'), [], $this->owner));
        $other = $this->owner(Tenant::factory()->businessType(BusinessType::Taxi)->create());
        $this->actingAs($other)->get(route('operator.contracts.index'))->assertOk()->assertDontSee('NCL');
        foreach ([route('operator.contracts.show', $c), route('operator.contracts.bills.pdf', $bill), route('operator.contracts.bills.create', $c)] as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->post(route('operator.contracts.bills.pay', $bill), ['amount' => 1, 'paid_on' => '2027-02-01'])->assertNotFound();
        $this->post(route('operator.contracts.store'), ['company_name' => 'X', 'state' => 'Delhi', 'starts_on' => '2027-02-01', 'gst_mode' => 'none', 'vehicles' => [['vehicle_id' => $c->vehicles[0]->vehicle_id, 'rate_type' => 'day', 'rate' => 1]]])->assertSessionHasErrors('vehicles.0.vehicle_id');

        $staff = User::factory()->operatorOf($this->tenant, 'booking-manager')->create();
        $this->actingAs($staff)->get(route('operator.contracts.index'))->assertForbidden();
        $this->get(route('operator.attendance.index'))->assertForbidden();
        $this->get(route('operator.dashboard'))->assertOk()->assertDontSee('Vehicles with companies');
    }

    public function test_truck_without_category_and_machine_without_registration(): void
    {
        $base = ['make' => 'Tata', 'model' => 'Signa', 'fuel_type' => 'diesel', 'ownership' => 'owned', 'status' => 'active', 'is_available' => 1];
        $this->actingAs($this->owner)->post(route('operator.vehicles.store'), $base + ['registration_number' => 'MP66H4321', 'vehicle_type' => 'tipper'])->assertSessionHasNoErrors();
        $this->post(route('operator.vehicles.store'), $base + ['registration_number' => 'EXC-205-7', 'vehicle_type' => 'excavator'])->assertSessionHasNoErrors();
        $this->post(route('operator.vehicles.store'), $base + ['registration_number' => 'EXC2058', 'vehicle_type' => 'car'])->assertSessionHasErrors(['registration_number', 'vehicle_category_id']);
        $this->assertSame(1, VehicleCategory::query()->where('slug', 'heavy-vehicle')->count());
        $this->assertFalse(VehicleCategory::query()->availableTo($this->tenant->id)->get()->contains('slug', 'heavy-vehicle'));
        $v = $this->ctx(fn () => Vehicle::where('registration_number', 'EXC2057')->first());
        $this->get(route('operator.vehicles.show', $v))->assertOk();
        $this->get(route('operator.vehicles.edit', $v))->assertOk();
    }

    public function test_reminder_before_a_contract_ends(): void
    {
        $this->contract([['vehicle_id' => $this->vehicle()->id, 'rate_type' => 'day', 'rate' => 1]], ['ends_on' => '2027-02-18']);
        $items = app(FleetExpiryService::class)->itemsFor($this->tenant, [15]);
        $this->assertSame([['contract', 'NCL', 15]], array_values(array_map(fn ($i) => [$i['kind'], $i['name'], $i['days']], array_filter($items, fn ($i) => $i['kind'] === 'contract'))));
    }

    public function test_next_period_follows_the_last_bill(): void
    {
        $c = $this->contract([['vehicle_id' => $this->vehicle()->id, 'rate_type' => 'monthly', 'rate' => 30000]], ['starts_on' => '2026-12-26']);
        $next = fn () => array_map(fn ($d) => $d->toDateString(), $this->ctx(fn () => app(ContractBillingService::class)->nextPeriod($c)));
        $this->assertSame(['2026-12-26', '2026-12-31'], $next());
        $bill = $this->ctx(fn () => app(ContractBillingService::class)->issue($c, Carbon::parse('2026-12-26'), Carbon::parse('2027-01-25'), [], $this->owner));
        $this->assertSame('30000.00', (string) $bill->taxable); // a 26th–25th cycle is one full month
        $this->assertSame(['2027-01-26', '2027-02-25'], $next());
    }
}
