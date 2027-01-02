<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\ContractPayment;
use App\Models\Invoice;
use App\Services\Contracts\ContractBillingService;
use App\Support\ContractOptions;
use App\Support\FleetOptions;
use App\Support\Money;
use App\Support\Tenancy\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Monthly bill of a contract: preview → issue → PDF, log sheet, payments. */
class ContractBillController extends Controller
{
    public function __construct(private ContractBillingService $billing) {}

    public function create(Request $request, Contract $contract, TenantContext $context): View
    {
        [$from, $to] = $this->period($request, $contract);

        return view('operator.contracts.bill', [
            'contract' => $contract->load('company'), 'from' => $from, 'to' => $to, 'bill' => $this->billing->preview($contract, $from, $to),
            'existing' => $this->billing->billFor($contract, $from, $to), 'hasBank' => filled($context->get()->settings['bank']['account'] ?? null),
        ]);
    }

    public function store(Request $request, Contract $contract): RedirectResponse
    {
        $data = $request->validate([
            'from' => ['required', 'date'], 'to' => ['required', 'date', 'after_or_equal:from'],
            'adjustments' => ['nullable', 'array', 'max:10'], 'adjustments.*.label' => ['nullable', 'required_with:adjustments.*.amount', 'string', 'max:200', ContractOptions::LATIN],
            'adjustments.*.amount' => ['nullable', 'required_with:adjustments.*.label', 'numeric', 'min:0', 'max:99999999'], 'adjustments.*.sign' => ['nullable', 'in:cut,add'],
        ], ['not_regex' => __('Write the reason in English letters. It is printed on the bill.')], ['adjustments.*.label' => __('Reason'), 'adjustments.*.amount' => __('Amount')]);
        $adjustments = collect($data['adjustments'] ?? [])->filter(fn ($a) => (float) ($a['amount'] ?? 0) > 0)
            ->map(fn ($a) => ['label' => $a['label'], 'amount' => (($a['sign'] ?? 'cut') === 'cut' ? '-' : '').number_format((float) $a['amount'], 2, '.', '')])->values()->all();
        $invoice = $this->billing->issue($contract, Carbon::parse($data['from'])->startOfDay(), Carbon::parse($data['to'])->startOfDay(), $adjustments, $request->user());

        return redirect()->route('operator.contracts.show', $contract)->with('success', __('Bill :no is ready. Download it and send it to the company.', ['no' => $invoice->number]));
    }

    public function show(Invoice $invoice): View
    {
        return view('shared.booking-invoice', ['invoice' => $this->contractBill($invoice), 'pdf' => false, 'backUrl' => route('operator.contracts.show', $invoice->contract_id)]);
    }

    public function pdf(Invoice $invoice): Response
    {
        return InvoiceController::renderPdf($this->contractBill($invoice));
    }

    /** Log sheet of the billed days (?invoice) or of any period while the month is still running. */
    public function logSheet(Request $request, Contract $contract, TenantContext $context): Response
    {
        [$from, $to] = $this->period($request, $contract);
        $bill = $this->billing->preview($contract->load('company'), $from, $to);
        $bill->vehicles->each(fn ($v) => $v->logs->load('driver:id,name'));

        return Pdf::loadView('shared.contract-log-sheet', ['contract' => $contract, 'from' => $from, 'to' => $to, 'vehicles' => $bill->vehicles, 'tenant' => $context->get()])
            ->setPaper('a4')->setOption(['defaultFont' => 'DejaVu Sans', 'isRemoteEnabled' => false, 'isFontSubsettingEnabled' => true])
            ->download('log-sheet-'.$from->format('Y-m-d').'-'.$to->format('Y-m-d').'.pdf');
    }

    public function cancel(Request $request, Invoice $invoice): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:200']]);
        $note = $this->billing->cancel($this->contractBill($invoice), $data['reason'], $request->user());

        return redirect()->route('operator.contracts.show', $invoice->contract_id)->with('success', __('Bill cancelled with credit note :no. Correct the attendance and make the bill again.', ['no' => $note->number]));
    }

    public function pay(Request $request, Invoice $invoice): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['nullable', 'numeric', 'min:0', 'max:999999999'], 'tds' => ['nullable', 'numeric', 'min:0', 'max:999999999'], 'deduction' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'paid_on' => ['required', 'date', 'before_or_equal:today'], 'method' => ['nullable', Rule::in(array_keys(FleetOptions::payoutMethods()))], 'reference' => ['nullable', 'string', 'max:100'],
        ], [], ['paid_on' => __('Date')]);
        $this->billing->pay($this->contractBill($invoice), $data, $request->user());
        $left = $invoice->due();

        return back()->with('success', (float) $left > 0 ? __('Saved. :a is still left on this bill.', ['a' => Money::format($left)]) : __('Saved. This bill is fully settled.'));
    }

    public function undo(Request $request, ContractPayment $payment): RedirectResponse
    {
        $this->billing->undo($payment->load('invoice'), $request->user());

        return back()->with('success', __('Entry undone.'));
    }

    private function contractBill(Invoice $invoice): Invoice
    {
        abort_unless($invoice->contract_id !== null, 404);

        return $invoice->load(['items', 'contract', 'original']);
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function period(Request $request, Contract $contract): array
    {
        $d = $request->validate(['from' => ['nullable', 'date', 'required_with:to'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        if (empty($d['from']) || empty($d['to'])) {
            return $this->billing->nextPeriod($contract);
        }
        $from = Carbon::parse($d['from'])->startOfDay();
        $to = Carbon::parse($d['to'])->startOfDay();

        return [$from, $from->diffInDays($to) >= ContractBillingService::MAX_DAYS ? $from->copy()->addDays(ContractBillingService::MAX_DAYS - 1) : $to];
    }
}
