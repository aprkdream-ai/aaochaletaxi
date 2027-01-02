<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One line of the log sheet: what a contract vehicle did on one day. Locked while an issued bill covers the day. */
class VehicleDayLog extends Model
{
    use BelongsToTenant;

    protected $fillable = ['contract_vehicle_id', 'driver_id', 'log_date', 'status', 'meter_start', 'meter_end', 'quantity', 'remarks'];

    protected function casts(): array
    {
        return ['log_date' => 'date', 'meter_start' => 'decimal:1', 'meter_end' => 'decimal:1', 'quantity' => 'decimal:2'];
    }

    public function contractVehicle(): BelongsTo
    {
        return $this->belongsTo(ContractVehicle::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class)->withTrashed();
    }

    /** Hours or km of the day from the meter. */
    public function metered(): string
    {
        return $this->meter_start !== null && $this->meter_end !== null ? bcsub((string) $this->meter_end, (string) $this->meter_start, 1) : '0';
    }
}
