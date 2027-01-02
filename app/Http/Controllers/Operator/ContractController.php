<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\ClientCompany;
use App\Models\Contract;
use App\Models\ContractVehicle;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Models\VehicleDayLog;
use App\Rules\IndianState;
use App\Services\AuditLogger;
use App\Services\Contracts\ContractBillingService;
use App\Services\Contracts\ContractService;
use App\Services\Contracts\DayLogService;
use App\Services\Finance\FleetReportService;
use App\Support\ContractOptions;
use App\Support\India;
use App\Support\Money;
use App\Support\Phone;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Vehicles given to companies on contract. */
class ContractController extends Controller
{
    private const GSTIN = '/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/';

    public function __construct(private ContractService $service, private TenantContext $context) {}

    public function index(ContractBillingService $billing): View
    {
        $due = $billing->dueBills();
        $sum = fn ($bills) => Money::add('0', ...$bills->map(fn ($i) => $i->due())->all());
        $late = fn ($i) => $i->due_on && $i->due_on->isPast() && ! $i->due_on->isToday() ? (int) $i->due_on->diffInDays(today()) : 0;

        return view('operator.contracts.index', [
            'contracts' => Contract::query()->with(['company:id,name', 'vehicles.vehicle'])->orderByRaw("case when status = 'active' then 0 else 1 end")->latest('id')->paginate(20),
            'due' => $due, 'late' => $late,
            'dueByContract' => $due->groupBy('contract_id')->map($sum),
            'ageing' => [
                __('Not late') => $sum($due->filter(fn ($i) => $late($i) === 0)),
                __('1–30 days late') => $sum($due->filter(fn ($i) => $late($i) >= 1 && $late($i) <= 30)),
                __('31–60 days late') => $sum($due->filter(fn ($i) => $late($i) >= 31 && $late($i) <= 60)),
                __('60+ days late') => $sum($due->filter(fn ($i) => $late($i) > 60)),
            ],
            'total' => $sum($due),
        ]);
    }

    public function create(): View
    {
        return view('operator.contracts.create', $this->lists() + ['companies' => ClientCompany::query()->orderBy('name')->get(), 'hasGst' => filled($this->context->get()->gstin)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $isNew = ! $request->filled('client_company_id');
        $this->clean($request);
        $data = $request->validate(
            ['client_company_id' => ['nullable', 'integer', Rule::exists('client_companies', 'id')->where('tenant_id', $this->context->id())]]
            + ($isNew ? $this->companyRules() : []) + $this->contractRules()
            + ['vehicles' => ['required', 'array', 'min:1', 'max:100']] + $this->vehicleRules('vehicles.*.'),
            $this->messages(), $this->names()
        );
        $company = $isNew ? $this->companyData($data) : null;
        $contract = $this->service->create($this->contractData($data), $company, array_values($data['vehicles']), $request->user());

        return redirect()->route('operator.contracts.show', $contract)->with('success', __('Contract saved. Now fill attendance every day; the bill is made from it.'));
    }

    public function show(Request $request, Contract $contract, ContractBillingService $billing, FleetReportService $costs): View
    {
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $contract->load(['company', 'vehicles.vehicle', 'vehicles.driver', 'bills' => fn ($q) => $q->withSum('contractPayments', 'amount')->with('contractPayments.reversal')]);
        $month = $request->filled('month') ? Carbon::createFromFormat('!Y-m', $request->query('month')) : today()->startOfMonth();
        $summary = $billing->preview($contract, $month, $month->copy()->endOfMonth()->startOfDay()->min(today())); // running month: income till today
        $cost = $costs->vehicles($month, $month->copy()->endOfMonth())->mapWithKeys(fn ($r) => [$r->vehicle->id => $r->total]);
        [$from, $to] = $billing->nextPeriod($contract);

        return view('operator.contracts.show', $this->lists() + [
            'contract' => $contract, 'month' => $month, 'summary' => $summary, 'cost' => $cost,
            'next' => ['from' => $from, 'to' => $to, 'ready' => $to->lte(today()), 'missing' => $billing->preview($contract, $from, $to)->missing],
            'missingToday' => $this->missingToday($contract),
            'hasBank' => filled($this->context->get()->settings['bank']['account'] ?? null),
            'due' => Money::add('0', ...$contract->bills->map->due()->all()),
        ]);
    }

    public function edit(Contract $contract): View
    {
        return view('operator.contracts.edit', ['contract' => $contract->load('company'), 'hasGst' => filled($this->context->get()->gstin)]);
    }

    public function update(Request $request, Contract $contract): RedirectResponse
    {
        $this->clean($request);
        $data = $request->validate($this->companyRules($contract->company) + $this->contractRules(), $this->messages(), $this->names());
        $this->service->update($contract, $this->contractData($data), $this->companyData($data));

        return redirect()->route('operator.contracts.show', $contract)->with('success', __('Contract updated. Bills already made do not change.'));
    }

    public function close(Contract $contract): RedirectResponse
    {
        $contract->isActive() ? $this->service->close($contract) : $this->service->reopen($contract);

        return back()->with('success', $contract->isActive() ? __('Contract opened again.') : __('Contract closed. Its bills and attendance stay here.'));
    }

    public function storeVehicle(Request $request, Contract $contract): RedirectResponse
    {
        $data = $request->validate($this->vehicleRules(), $this->messages(), $this->names());
        $this->service->saveVehicle($contract, new ContractVehicle, $data);

        return back()->with('success', __('Vehicle added to the contract.'));
    }

    public function updateVehicle(Request $request, ContractVehicle $row): RedirectResponse
    {
        $rules = $this->vehicleRules();
        unset($rules['vehicle_id']);
        $this->service->saveVehicle($row->contract, $row, $request->validate($rules, $this->messages(), $this->names()));

        return back()->with('success', __('Saved. Bills already made do not change.'));
    }

    public function destroyVehicle(ContractVehicle $row): RedirectResponse
    {
        $this->service->removeVehicle($row);

        return back()->with('success', __('Vehicle removed from the contract.'));
    }

    /** Bank account printed on every contract bill, so the company pays the operator directly. */
    public function bank(Request $request, AuditLogger $audit): RedirectResponse
    {
        $request->merge(['ifsc' => strtoupper(trim((string) $request->input('ifsc'))), 'account' => preg_replace('/\s+/', '', (string) $request->input('account'))]);
        $data = $request->validate([
            'holder' => ['required', 'string', 'max:150', ContractOptions::LATIN], 'bank_name' => ['required', 'string', 'max:100', ContractOptions::LATIN],
            'account' => ['required', 'regex:/^\d{6,20}$/', 'confirmed'], 'ifsc' => ['required', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/'],
        ], ['not_regex' => __('Write this in English letters. It is printed on the bill.'), 'ifsc.regex' => __('Enter the 11-letter IFSC from your cheque book, for example SBIN0001234.'), 'account.regex' => __('Enter only the digits of the account number.'), 'account.confirmed' => __('Both account numbers must be the same.')]);
        $tenant = $this->context->get();
        $tenant->settings = array_merge($tenant->settings ?? [], ['bank' => $data]);
        $tenant->save();
        $audit->log('tenant.bank_updated', $tenant, [], ['bank_name' => $data['bank_name'], 'ifsc' => $data['ifsc'], 'account_last4' => substr($data['account'], -4)]);

        return back()->with('success', __('Bank account saved. It will be printed on your bills.'));
    }

    private function missingToday(Contract $contract): int
    {
        $working = $contract->vehicles->filter(fn ($v) => $v->setRelation('contract', $contract)->worksOn(today()));
        if (DayLogService::billedOn(today()->toDateString(), $contract->id)->exists()) {
            return 0;
        }

        return $working->count() - VehicleDayLog::query()->whereIn('contract_vehicle_id', $working->pluck('id'))->whereDate('log_date', today())->count();
    }

    private function lists(): array
    {
        return [
            'vehicles' => Vehicle::query()->where('status', '!=', 'inactive')->orderBy('registration_number')->get(['id', 'registration_number', 'make', 'model', 'vehicle_type']),
            'drivers' => Driver::query()->where('status', 'active')->orderBy('name')->get(['id', 'name', 'phone', 'user_id']),
        ];
    }

    private function clean(Request $request): void
    {
        $request->merge([
            'gstin' => $request->filled('gstin') ? strtoupper(trim($request->input('gstin'))) : null,
            'phone' => $request->filled('phone') ? Phone::normalize($request->input('phone')) : null,
            'state' => India::normalizeState($request->input('state')),
        ]);
    }

    private function companyRules(?ClientCompany $company = null): array
    {
        return [
            'company_name' => ['required', 'string', 'max:150', ContractOptions::LATIN, Rule::unique('client_companies', 'name')->where('tenant_id', $this->context->id())->ignore($company)],
            'gstin' => ['nullable', 'regex:'.self::GSTIN], 'state' => ['required', 'string', new IndianState], 'address' => ['nullable', 'string', 'max:255', ContractOptions::LATIN],
            'contact_name' => ['nullable', 'string', 'max:100'], 'phone' => ['nullable', 'regex:/^[6-9]\d{9}$/'], 'email' => ['nullable', 'email', 'max:150'],
        ];
    }

    private function contractRules(): array
    {
        return [
            'work_order_no' => ['nullable', 'string', 'max:60', ContractOptions::LATIN], 'site' => ['nullable', 'string', 'max:120', ContractOptions::LATIN],
            'starts_on' => ['required', 'date', 'after:2015-01-01'], 'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'gst_mode' => ['required', Rule::in(array_keys(ContractOptions::gstModes()))],
            'gst_percent' => ['required_unless:gst_mode,none', 'nullable', 'numeric', 'min:0', 'max:40'], 'tds_percent' => ['nullable', 'numeric', 'min:0', 'max:30'],
            'sac' => ['nullable', 'digits_between:4,8'], 'payment_days' => ['nullable', 'integer', 'min:0', 'max:365'], 'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    private function vehicleRules(string $p = ''): array
    {
        $tenant = $this->context->id();

        return [
            $p.'vehicle_id' => array_merge(['required', 'integer', Rule::exists('vehicles', 'id')->where('tenant_id', $tenant)->whereNull('deleted_at')], $p ? ['distinct'] : []),
            $p.'driver_id' => ['nullable', 'integer', Rule::exists('drivers', 'id')->where('tenant_id', $tenant)->whereNull('deleted_at')],
            $p.'rate_type' => ['required', Rule::in(array_keys(ContractOptions::rateTypes()))],
            $p.'rate' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            $p.'meter_unit' => ['nullable', 'in:none,hour,km'], $p.'included_units' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            $p.'extra_rate' => ['nullable', 'numeric', 'min:0', 'max:999999'], $p.'idle_paid' => ['nullable', 'boolean'], $p.'only_here' => ['nullable', 'boolean'],
            $p.'starts_on' => ['nullable', 'date'], $p.'ends_on' => ['nullable', 'date'],
        ];
    }

    private function messages(): array
    {
        return ['not_regex' => __('Write this in English letters. It is printed on the bill.'), 'gstin.regex' => __('Enter a valid 15-character GSTIN.'), 'company_name.unique' => __('This company is already saved. Choose it from the list.')];
    }

    private function names(): array
    {
        $names = ['company_name' => __('Company name'), 'starts_on' => __('Start date'), 'ends_on' => __('End date'), 'state' => __('State'), 'gst_percent' => __('GST %')];
        foreach (['vehicle_id' => __('Vehicle'), 'rate' => __('Rate'), 'rate_type' => __('How you charge'), 'driver_id' => __('Driver')] as $k => $label) {
            $names += [$k => $label, 'vehicles.*.'.$k => $label];
        }

        return $names;
    }

    private function companyData(array $d): array
    {
        return ['name' => $d['company_name'], 'gstin' => $d['gstin'] ?? null, 'state' => $d['state'], 'address' => $d['address'] ?? null, 'contact_name' => $d['contact_name'] ?? null, 'phone' => $d['phone'] ?? null, 'email' => $d['email'] ?? null];
    }

    private function contractData(array $d): array
    {
        $out = array_intersect_key($d, array_flip(['client_company_id', 'work_order_no', 'site', 'starts_on', 'ends_on', 'gst_mode', 'notes']));
        $out['gst_percent'] = $d['gst_mode'] === 'none' ? 0 : $d['gst_percent'];
        $out['tds_percent'] = $d['tds_percent'] ?? 0;
        $out['sac'] = $d['sac'] ?? '996601';
        $out['payment_days'] = $d['payment_days'] ?? 30;

        return array_filter($out, fn ($v, $k) => $k !== 'client_company_id' || $v, ARRAY_FILTER_USE_BOTH);
    }
}
