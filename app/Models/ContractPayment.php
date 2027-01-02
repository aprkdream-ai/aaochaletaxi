<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Settlement of a contract bill: money received, TDS cut or another cut by the company. Append-only; an undo is a negative row. */
class ContractPayment extends Model
{
    use BelongsToTenant;

    protected $fillable = ['contract_id', 'invoice_id', 'kind', 'amount', 'method', 'reference', 'paid_on'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'paid_on' => 'date'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Contract payments are append-only.'));
        static::deleting(fn () => throw new \LogicException('Contract payments are append-only.'));
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function reversal(): HasOne
    {
        return $this->hasOne(ContractPayment::class, 'reverses_id');
    }
}
