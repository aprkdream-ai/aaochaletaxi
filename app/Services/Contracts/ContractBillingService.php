<?php

namespace App\Services\Contracts;

use App\Models\Contract;
use App\Models\ContractPayment;
use App\Models\ContractVehicle;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Tenant;
use App\Models\User;
use App\Models\VehicleDayLog;
use App\Services\AuditLogger;
use App\Services\Finance\InvoiceService;
use App\Support\ContractOptions;
use App\Support\India;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Monthly bill of a company contract, worked out from the log sheet.
 *
 * monthly = rate for the days on contract − breakdown days + units above the free limit
 * day     = rate × days worked (idle days too, when the company pays for them)
 * hour/km/ton/trip = the larger of (units done, minimum units) × rate
 *
 * Bill text is English on purpose (D74).
 */
class ContractBillingService
{
    public const MAX_DAYS = 31;

    public function __construct(private InvoiceService $invoices, private AuditLogger $audit) {}

    /**
     * @param  list<array{label:string, amount:string|float}>  $adjustments  signed amounts before GST (e.g. diesel given by the company = negative)
     */
    public function preview(Contract $contract, CarbonInterface $from, CarbonInterface $to, array $adjustments = []): object
    {
        $contract->loadMissing(['company', 'vehicles.vehicle']);
        $contract->vehicles->each->setRelation('contract', $contract);
        $logs = VehicleDayLog::query()->whereIn('contract_vehicle_id', $contract->vehicles->pluck('id'))
            ->whereDate('log_date', '>=', $from->toDateString())->whereDate('log_date', '<=', $to->toDateString())->orderBy('log_date')->get()->groupBy('contract_vehicle_id');

        $vehicles = $contract->vehicles->map(fn (ContractVehicle $v) => $this->vehicle($v, $from, $to, $logs->get($v->id, collect())))->filter()->values();
        $lines = $vehicles->flatMap(fn ($v) => $v->lines)->all();
        foreach ($adjustments as $a) {
            $lines[] = ['description' => mb_substr(trim($a['label']), 0, 200), 'amount' => Money::round((string) $a['amount']), 'vehicle_id' => null];
        }

        $taxable = Money::add('0', ...array_column($lines, 'amount'));
        $percent = $contract->gst_mode === 'none' ? '0' : (string) $contract->gst_percent;
        $interState = $this->interState($contract);
        $half = Money::percent($taxable, bcdiv($percent, '2', 4)); // CGST and SGST are always equal
        $gst = $interState ? Money::percent($taxable, $percent) : Money::add($half, $half);
        $charged = $contract->gst_mode === 'charge' ? $gst : '0.00';
        $half = $contract->gst_mode === 'charge' ? $half : '0.00';
        $exact = Money::add($taxable, $charged);
        $total = number_format(round((float) $exact), 2, '.', '');

        return (object) [
            'from' => $from, 'to' => $to, 'vehicles' => $vehicles, 'lines' => $lines, 'taxable' => $taxable, 'gst_percent' => $percent,
            'gst' => $gst, 'inter_state' => $interState, 'cgst' => $interState ? '0.00' : $half, 'sgst' => $interState ? '0.00' : $half, 'igst' => $interState ? $charged : '0.00',
            'round_off' => Money::sub($total, $exact), 'total' => $total,
            'tds' => number_format(round((float) Money::percent($taxable, (string) $contract->tds_percent)), 2, '.', ''),
            'missing' => $vehicles->sum('missing'), 'no_reading' => $vehicles->sum('no_reading'),
        ];
    }

    /** @param list<array{label:string, amount:string|float}> $adjustments */
    public function issue(Contract $contract, CarbonInterface $from, CarbonInterface $to, array $adjustments, User $user): Invoice
    {
        $days = (int) $from->diffInDays($to) + 1;
        if ($days < 1 || $days > self::MAX_DAYS) {
            throw ValidationException::withMessages(['to' => __('One bill can cover at most one month.')]);
        }
        if ($to->toDateString() > today()->toDateString()) {
            throw ValidationException::withMessages(['to' => __('The bill can be made only after the last day of the period.')]);
        }

        return DB::transaction(function () use ($contract, $from, $to, $adjustments, $user) {
            Contract::query()->whereKey($contract->id)->lockForUpdate()->firstOrFail();
            if ($other = $this->billFor($contract, $from, $to)) {
                throw ValidationException::withMessages(['to' => __('Bill :no already covers these days.', ['no' => $other->number])]);
            }
            $p = $this->preview($contract, $from, $to, $adjustments);
            if ((float) $p->taxable <= 0) {
                throw ValidationException::withMessages(['to' => __('There is nothing to bill for these days. Fill the attendance first.')]);
            }
            $tenant = Tenant::findOrFail($contract->tenant_id);
            if ($contract->gst_mode === 'charge' && blank($tenant->gstin)) {
                throw ValidationException::withMessages(['to' => __('You add GST on this bill, but your own GST number is missing. Add it in Business profile, or choose “No GST” in this contract.')]);
            }
            $company = $contract->company;

            $invoice = new Invoice([
                'contract_id' => $contract->id, 'period_from' => $from->toDateString(), 'period_to' => $to->toDateString(),
                'due_on' => today()->addDays($contract->payment_days)->toDateString(), 'reverse_charge' => $contract->gst_mode === 'reverse',
                'type' => 'invoice', 'number' => $this->invoices->nextNumber($tenant), 'status' => 'issued', 'invoice_date' => today()->toDateString(),
                'seller' => $this->invoices->seller($tenant) + ['bank' => $tenant->settings['bank'] ?? null],
                'buyer' => ['name' => $company->name, 'phone' => $company->phone, 'email' => $company->email, 'gstin' => $company->gstin, 'address' => $company->address, 'state' => $company->state,
                    'work_order_no' => $contract->work_order_no, 'site' => $contract->site],
                'place_of_supply' => $company->state, 'inter_state' => $p->inter_state,
                'taxable' => $p->taxable, 'gst_percent' => $p->gst_percent, 'cgst' => $p->cgst, 'sgst' => $p->sgst, 'igst' => $p->igst,
                'reimbursements' => 0, 'round_off' => $p->round_off, 'total' => $p->total,
                'notes' => mb_substr('Vehicle hire '.$from->format('d M Y').' to '.$to->format('d M Y').($contract->site ? ' · '.$contract->site : ''), 0, 500),
            ]);
            $invoice->created_by = $user->id;
            $invoice->save();
            foreach ($p->lines as $line) {
                InvoiceItem::create($line + ['invoice_id' => $invoice->id, 'sac' => $contract->sac, 'taxable' => true]);
            }
            $this->audit->log('contract.billed', $invoice, [], ['number' => $invoice->number, 'total' => $invoice->total]);

            return $invoice;
        });
    }

    /** Wrong bill: credit note, and the days open again for correction. */
    public function cancel(Invoice $invoice, string $reason, User $user): Invoice
    {
        return DB::transaction(function () use ($invoice, $reason, $user) {
            Contract::query()->whereKey($invoice->contract_id)->lockForUpdate()->firstOrFail();
            if ((float) $invoice->contractPayments()->sum('amount') > 0) {
                throw ValidationException::withMessages(['invoice' => __('Money is already entered on this bill. Undo those entries first.')]);
            }

            return $this->invoices->creditNote($invoice, $reason, $user);
        });
    }

    /** @param array{amount?:mixed, tds?:mixed, deduction?:mixed, method?:?string, reference?:?string, paid_on:string} $data */
    public function pay(Invoice $invoice, array $data, User $user): void
    {
        DB::transaction(function () use ($invoice, $data, $user) {
            $locked = Invoice::query()->whereNotNull('contract_id')->lockForUpdate()->findOrFail($invoice->id);
            $rows = array_filter(['receipt' => $data['amount'] ?? 0, 'tds' => $data['tds'] ?? 0, 'deduction' => $data['deduction'] ?? 0], fn ($v) => (float) $v > 0);
            $rows = array_map(fn ($v) => number_format((float) $v, 2, '.', ''), $rows);
            $sum = Money::add('0', ...array_values($rows));
            if ($rows === []) {
                throw ValidationException::withMessages(['amount' => __('Write the amount that came.')]);
            }
            if (bccomp($sum, $locked->due(), 2) === 1) {
                throw ValidationException::withMessages(['amount' => __('Only :a is left on this bill.', ['a' => Money::format($locked->due())])]);
            }
            foreach ($rows as $kind => $amount) {
                $row = new ContractPayment(['contract_id' => $locked->contract_id, 'invoice_id' => $locked->id, 'kind' => $kind, 'amount' => $amount,
                    'method' => $kind === 'receipt' ? ($data['method'] ?? 'bank_transfer') : null, 'reference' => $data['reference'] ?? null, 'paid_on' => $data['paid_on']]);
                $row->recorded_by = $user->id;
                $row->save();
            }
            $this->audit->log('contract.payment', $locked, [], $rows);
        });
    }

    public function undo(ContractPayment $payment, User $user): void
    {
        DB::transaction(function () use ($payment, $user) {
            Invoice::query()->lockForUpdate()->findOrFail($payment->invoice_id);
            if ((float) $payment->amount <= 0 || $payment->reversal()->exists()) {
                throw ValidationException::withMessages(['payment' => __('This entry is already undone.')]);
            }
            $row = new ContractPayment(['contract_id' => $payment->contract_id, 'invoice_id' => $payment->invoice_id, 'kind' => $payment->kind, 'amount' => '-'.$payment->amount,
                'method' => $payment->method, 'paid_on' => $payment->paid_on->toDateString()]);
            $row->reverses_id = $payment->id;
            $row->recorded_by = $user->id;
            $row->save();
            $this->audit->log('contract.payment_undone', $payment->invoice, ['amount' => $payment->amount], []);
        });
    }

    public function billFor(Contract $contract, CarbonInterface $from, CarbonInterface $to): ?Invoice
    {
        return Invoice::query()->where('contract_id', $contract->id)->where('type', 'invoice')->where('status', 'issued')
            ->whereDate('period_from', '<=', $to->toDateString())->whereDate('period_to', '>=', $from->toDateString())->first();
    }

    /** The oldest finished month without a bill; else the running month. @return array{0: Carbon, 1: Carbon} */
    public function nextPeriod(Contract $contract): array
    {
        $last = Invoice::query()->where('contract_id', $contract->id)->where('type', 'invoice')->where('status', 'issued')->orderByDesc('period_to')->first()?->period_to;
        $start = $last ? Carbon::parse($last)->addDay() : Carbon::parse($contract->starts_on)->max(today()->subMonthsNoOverflow(2)->startOfMonth());
        // Bills that run 26th–25th keep that cycle.
        $end = $start->day === 1 || ! $last ? $start->copy()->endOfMonth()->startOfDay() : $start->copy()->addMonthNoOverflow()->subDay();
        if ($contract->ends_on && $contract->ends_on->lt($end) && $contract->ends_on->gte($start)) {
            $end = Carbon::parse($contract->ends_on);
        }

        return [$start->startOfDay(), $end];
    }

    /** Issued bills that still have money due, oldest due date first. */
    public function dueBills(?Contract $contract = null): Collection
    {
        return Invoice::query()->with('contract.company:id,name')->whereNotNull('contract_id')->where('type', 'invoice')->where('status', 'issued')
            ->when($contract, fn ($q) => $q->where('contract_id', $contract->id))
            ->withSum('contractPayments', 'amount')->orderBy('due_on')->orderBy('id')->get()
            ->filter(fn (Invoice $i) => (float) $i->due() > 0)->values();
    }

    /** Same state = CGST + SGST, other state = IGST. GSTIN decides when both are known, else the state names. */
    private function interState(Contract $contract): bool
    {
        $tenant = Tenant::findOrFail($contract->tenant_id);
        $mine = (filled($tenant->gstin) ? India::STATES[substr($tenant->gstin, 0, 2)] ?? null : null) ?? $tenant->state;

        return filled($mine) && filled($contract->company->state) && $mine !== $contract->company->state;
    }

    private function vehicle(ContractVehicle $v, CarbonInterface $from, CarbonInterface $to, Collection $logs): ?object
    {
        $start = max($from->toDateString(), $v->from()->toDateString());
        $end = min($to->toDateString(), $v->until()?->toDateString() ?? $to->toDateString());
        if ($start > $end) {
            return null;
        }
        $logs = $logs->filter(fn ($l) => $l->log_date->toDateString() >= $start && $l->log_date->toDateString() <= $end)->values(); // dates changed later
        $days = (int) Carbon::parse($start)->diffInDays(Carbon::parse($end)) + 1;
        $span = (int) $from->diffInDays($to) + 1;
        $cycle = $span >= 28 ? $span : $from->daysInMonth; // part of a month is charged per day of that month

        $count = $logs->countBy('status');
        [$worked, $idle, $down] = [$count->get('worked', 0), $count->get('idle', 0), $count->get('breakdown', 0)];
        $unpaid = $down + ($v->idle_paid ? 0 : $idle);
        $payable = max(0, $days - $unpaid);
        $units = $v->needs() === 'quantity'
            ? $logs->reduce(fn ($c, $l) => bcadd($c, (string) ($l->quantity ?? 0), 2), '0')
            : $logs->reduce(fn ($c, $l) => bcadd($c, $l->metered(), 2), '0');
        $until = min($end, today()->toDateString());
        $missing = $until >= $start ? max(0, (int) Carbon::parse($start)->diffInDays(Carbon::parse($until)) + 1 - $logs->count()) : 0;

        $name = $v->vehicle->displayRegistration().' ('.trim($v->vehicle->make.' '.$v->vehicle->model).')';
        $part = fn (string $amount, int $n) => Money::round(bcdiv(bcmul($amount, (string) $n, 6), (string) $cycle, 6));
        $share = Money::round(bcdiv(bcmul((string) $v->included_units, (string) $payable, 6), (string) $cycle, 6)); // free or minimum units for the payable days
        $num = fn ($n) => ContractOptions::num($n);
        $rate = fn (string $r) => number_format((float) $r, 2);
        $unit = $v->unitLabel('en');
        $lines = [];
        $add = function (string $text, string $amount) use (&$lines, $v) {
            $lines[] = ['description' => mb_substr($text, 0, 255), 'amount' => $amount, 'vehicle_id' => $v->vehicle_id];
        };

        if ($v->rate_type === 'monthly') {
            $add("$name - monthly hire, $days of $cycle days × Rs ".$rate($v->rate), $part((string) $v->rate, $days));
            if ($unpaid > 0) {
                $add("$name - less $unpaid ".($v->idle_paid ? 'breakdown' : 'idle / breakdown').' day'.($unpaid > 1 ? 's' : ''), Money::sub('0', $part((string) $v->rate, $unpaid)));
            }
            $extra = bcsub($units, $share, 2);
            if ((float) $v->extra_rate > 0 && bccomp($extra, '0', 2) === 1) {
                $add("$name - extra {$num($extra)} $unit (above {$num($share)}) × Rs ".$rate($v->extra_rate), Money::mul($extra, (string) $v->extra_rate));
            }
        } elseif ($v->rate_type === 'day') {
            $paid = $worked + ($v->idle_paid ? $idle : 0);
            if ($paid > 0) {
                $add("$name - $paid day".($paid > 1 ? 's' : '').' × Rs '.$rate($v->rate), Money::mul((string) $paid, (string) $v->rate));
            }
        } else {
            $billed = bccomp($share, $units, 2) === 1 && $logs->isNotEmpty() ? $share : $units;
            if (bccomp($billed, '0', 2) === 1) {
                $add("$name - {$num($billed)} $unit × Rs ".$rate($v->rate).(bccomp($billed, $units, 2) === 1 ? " (minimum; actual {$num($units)})" : ''), Money::mul($billed, (string) $v->rate));
            }
        }

        return (object) [
            'row' => $v, 'from' => $start, 'to' => $end, 'days' => $days, 'worked' => $worked, 'idle' => $idle, 'breakdown' => $down, 'missing' => $missing,
            'no_reading' => $v->needs() === 'meter' ? $logs->where('status', 'worked')->whereNull('meter_end')->count() : 0,
            'units' => $units, 'logs' => $logs, 'lines' => $lines, 'amount' => Money::add('0', ...array_column($lines, 'amount')),
        ];
    }
}
