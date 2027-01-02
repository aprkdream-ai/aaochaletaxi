<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Work order of a company: which vehicles run there, at what rate, and how the monthly bill is taxed. */
class Contract extends Model
{
    use BelongsToTenant;

    protected $fillable = ['client_company_id', 'work_order_no', 'site', 'starts_on', 'ends_on', 'gst_mode', 'gst_percent', 'tds_percent', 'sac', 'payment_days', 'notes'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date', 'gst_percent' => 'decimal:2', 'tds_percent' => 'decimal:2'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(ClientCompany::class, 'client_company_id');
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(ContractVehicle::class)->orderBy('id');
    }

    /** Bills (not credit notes), newest period first. */
    public function bills(): HasMany
    {
        return $this->hasMany(Invoice::class)->where('type', 'invoice')->orderByDesc('period_from')->orderByDesc('id');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('status', 'active');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
