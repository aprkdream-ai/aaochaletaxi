<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use BelongsToTenant;

    protected $table = 'invoices';

    protected $fillable = ['booking_id', 'contract_id', 'period_from', 'period_to', 'due_on', 'reverse_charge', 'type', 'number', 'credit_note_for', 'status', 'invoice_date', 'seller', 'buyer', 'place_of_supply', 'inter_state', 'taxable', 'gst_percent', 'cgst', 'sgst', 'igst', 'reimbursements', 'round_off', 'total', 'notes'];

    protected function casts(): array
    {
        return ['invoice_date' => 'date', 'period_from' => 'date', 'period_to' => 'date', 'due_on' => 'date', 'reverse_charge' => 'boolean', 'seller' => 'array', 'buyer' => 'array', 'inter_state' => 'boolean', 'taxable' => 'decimal:2', 'gst_percent' => 'decimal:2', 'cgst' => 'decimal:2', 'sgst' => 'decimal:2', 'igst' => 'decimal:2', 'reimbursements' => 'decimal:2', 'round_off' => 'decimal:2', 'total' => 'decimal:2'];
    }

    protected static function booted(): void
    {
        // Issued documents are immutable; only the status may change (issued → credited).
        static::updating(function (Invoice $i) {
            if (array_diff(array_keys($i->getDirty()), ['status', 'updated_at'])) {
                throw new \LogicException('Invoices are immutable. Issue a credit note instead.');
            }
        });
        static::deleting(fn () => throw new \LogicException('Invoices cannot be deleted.'));
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('id');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function contractPayments(): HasMany
    {
        return $this->hasMany(ContractPayment::class)->orderBy('id');
    }

    /** Contract bills: what the company still has to settle. Needs the contract_payments_sum_amount aggregate or the loaded rows. */
    public function due(): string
    {
        if ($this->status !== 'issued') {
            return '0.00';
        }
        $settled = array_key_exists('contract_payments_sum_amount', $this->attributes)
            ? (float) $this->attributes['contract_payments_sum_amount']
            : (float) $this->contractPayments()->sum('amount');

        return Money::sub((string) $this->total, $settled);
    }

    public function original(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'credit_note_for');
    }

    public function isCreditNote(): bool
    {
        return $this->type === 'credit_note';
    }

    public function title(): string
    {
        return match (true) {
            $this->isCreditNote() => __('Credit note'),
            filled($this->seller['gstin'] ?? null) => __('Tax invoice'),
            default => __('Invoice'),
        };
    }

    public function tax(): string
    {
        return Money::add((string) $this->cgst, (string) $this->sgst, (string) $this->igst);
    }
}
