<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Support\ContractOptions;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/** One vehicle working under a contract, with its rate. */
class ContractVehicle extends Model
{
    use BelongsToTenant;

    protected $fillable = ['contract_id', 'vehicle_id', 'driver_id', 'rate_type', 'rate', 'meter_unit', 'included_units', 'extra_rate', 'idle_paid', 'starts_on', 'ends_on'];

    protected function casts(): array
    {
        return ['rate' => 'decimal:2', 'included_units' => 'decimal:2', 'extra_rate' => 'decimal:2', 'idle_paid' => 'boolean', 'starts_on' => 'date', 'ends_on' => 'date'];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class)->withTrashed();
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class)->withTrashed();
    }

    public function logs(): HasMany
    {
        return $this->hasMany(VehicleDayLog::class)->orderBy('log_date');
    }

    /** First day this vehicle works here. */
    public function from(): CarbonInterface
    {
        return $this->starts_on && $this->starts_on->gt($this->contract->starts_on) ? $this->starts_on : $this->contract->starts_on;
    }

    /** Last day, or null when open-ended. */
    public function until(): ?CarbonInterface
    {
        $ends = array_filter([$this->ends_on, $this->contract->ends_on]);

        return $ends ? Carbon::parse(min(array_map(fn ($d) => $d->toDateString(), $ends))) : null;
    }

    public function worksOn(CarbonInterface $day): bool
    {
        $d = $day->toDateString();

        return $this->contract->isActive() && $this->from()->toDateString() <= $d && ($this->until()?->toDateString() ?? $d) >= $d;
    }

    /** What the log sheet must carry for this rate: 'meter', 'quantity' or null (attendance is enough). */
    public function needs(): ?string
    {
        return match (true) {
            in_array($this->rate_type, ['ton', 'trip'], true) => 'quantity',
            $this->meter_unit !== 'none' => 'meter',
            default => null,
        };
    }

    public function unitLabel(?string $locale = null): string
    {
        return match (true) {
            $this->rate_type === 'ton' => __('tons', [], $locale),
            $this->rate_type === 'trip' => __('trips', [], $locale),
            $this->meter_unit === 'hour' => __('hours', [], $locale),
            $this->meter_unit === 'km' => 'km',
            default => '',
        };
    }

    public function rateLabel(): string
    {
        return ContractOptions::rate((string) $this->rate, $this->rate_type);
    }

    /** Vehicles whose own dates and contract dates cover the day, under an active contract. */
    public function scopeWorkingOn(Builder $q, string $date): Builder
    {
        $covers = fn (Builder $w, string $start, string $end) => $w->where(fn ($x) => $x->whereNull($start)->orWhereDate($start, '<=', $date))
            ->where(fn ($x) => $x->whereNull($end)->orWhereDate($end, '>=', $date));

        return $covers($q, 'starts_on', 'ends_on')->whereHas('contract', fn ($c) => $covers($c->where('status', 'active'), 'starts_on', 'ends_on'));
    }
}
