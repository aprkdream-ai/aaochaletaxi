<?php

namespace App\Services\Contracts;

use App\Models\ContractVehicle;
use App\Models\Driver;
use App\Models\Invoice;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleDayLog;
use App\Services\AuditLogger;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Daily attendance of contract vehicles, filled by the driver (one tap) or by the office. One row per vehicle and day. */
class DayLogService
{
    public const DISK = 'local';

    /** A driver may fill or correct this many past days; older days are for the office. */
    public const DRIVER_DAYS = 7;

    private const MAX_PER_DAY = ['hour' => 24, 'km' => 2000];

    public function __construct(private AuditLogger $audit) {}

    /** @param array{status:string, meter_start?:mixed, meter_end?:mixed, quantity?:mixed, remarks?:?string} $data */
    public function save(ContractVehicle $row, CarbonInterface $day, array $data, User $user, ?Driver $driver = null, ?UploadedFile $photo = null, string $prefix = ''): VehicleDayLog
    {
        $date = $day->toDateString();
        $fail = fn (string $field, string $message) => throw ValidationException::withMessages([$prefix.$field => $message]);
        if ($date > today()->toDateString() || ! $row->worksOn($day)) {
            $fail('status', __('This vehicle does not work here on this day.'));
        }

        $path = $photo?->storeAs('log-sheets/'.$row->tenant_id, Str::random(32).'.'.$photo->guessExtension(), self::DISK);
        try {
            return DB::transaction(function () use ($row, $date, $data, $user, $driver, $path, $fail) {
                ContractVehicle::query()->whereKey($row->id)->lockForUpdate()->first();
                $log = VehicleDayLog::query()->where('contract_vehicle_id', $row->id)->whereDate('log_date', $date)->first()
                    ?? new VehicleDayLog(['contract_vehicle_id' => $row->id, 'log_date' => $date]);
                if (self::billedOn($date, $row->contract_id)->exists()) {
                    $fail('status', __('This day is already on a bill. Cancel the bill first to change it.'));
                }
                $old = $log->exists ? $log->only(['status', 'meter_start', 'meter_end', 'quantity']) : [];

                $start = $end = $quantity = null;
                if ($data['status'] === 'worked') {
                    if ($row->needs() === 'meter') {
                        [$start, $end] = $this->meter($row, $date, $data, $fail);
                    } elseif ($row->needs() === 'quantity') {
                        $quantity = $data['quantity'] ?? null;
                        if ($quantity === null || (float) $quantity <= 0) {
                            $fail('quantity', $row->rate_type === 'ton' ? __('Write how many tons.') : __('Write how many trips.'));
                        }
                    }
                }

                $log->fill([
                    'status' => $data['status'], 'meter_start' => $start, 'meter_end' => $end, 'quantity' => $quantity,
                    'remarks' => filled($data['remarks'] ?? null) ? trim($data['remarks']) : null,
                    'driver_id' => $driver?->id ?? $log->driver_id ?? $row->driver_id,
                ]);
                $previousPhoto = $path ? $log->photo_path : null;
                if ($path) {
                    $log->photo_path = $path;
                }
                if (! $log->exists || $log->isDirty()) {
                    $log->recorded_by = $user->id;
                    $log->save();
                    if ($old) {
                        $this->audit->log('contract.day_changed', $log, $old, $log->only(array_keys($old)));
                    }
                }
                if ($end !== null && $row->meter_unit === 'km') {
                    Vehicle::query()->whereKey($row->vehicle_id)->where(fn ($q) => $q->whereNull('odometer_km')->orWhere('odometer_km', '<', (int) $end))->update(['odometer_km' => (int) $end]);
                }
                if ($previousPhoto) {
                    DB::afterCommit(fn () => Storage::disk(self::DISK)->delete($previousPhoto));
                }

                return $log;
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk(self::DISK)->delete($path);
            }
            throw $e;
        }
    }

    /** Last meter reading before the day, so nobody types the same number twice. */
    public function lastMeter(ContractVehicle $row, string $date): ?string
    {
        return VehicleDayLog::query()->where('contract_vehicle_id', $row->id)->whereNotNull('meter_end')->whereDate('log_date', '<', $date)
            ->orderByDesc('log_date')->first()?->meter_end;
    }

    /** Issued contract bills that cover the day: attendance of those days is locked. */
    public static function billedOn(string $date, ?int $contractId = null): Builder
    {
        return Invoice::query()->where('type', 'invoice')->where('status', 'issued')->whereDate('period_from', '<=', $date)->whereDate('period_to', '>=', $date)
            ->when($contractId, fn ($q) => $q->where('contract_id', $contractId), fn ($q) => $q->whereNotNull('contract_id'));
    }

    /** @return list<CarbonInterface> days (oldest first) in the window that nobody has filled and that are not billed yet */
    public function missingDays(ContractVehicle $row, CarbonInterface $from, CarbonInterface $to, ?Collection $logs = null): array
    {
        $filled = ($logs ?? $row->logs()->whereDate('log_date', '>=', $from->toDateString())->get())->map(fn ($l) => $l->log_date->toDateString())->all();
        $bills = Invoice::query()->where('contract_id', $row->contract_id)->where('type', 'invoice')->where('status', 'issued')
            ->whereDate('period_to', '>=', $from->toDateString())->get(['id', 'period_from', 'period_to']);
        $out = [];
        for ($d = $from->copy()->startOfDay(); $d->lte($to); $d = $d->copy()->addDay()) {
            if ($row->worksOn($d) && ! in_array($d->toDateString(), $filled, true) && ! $bills->contains(fn ($b) => $b->period_from->lte($d) && $b->period_to->gte($d))) {
                $out[] = $d;
            }
        }

        return $out;
    }

    /** The bill depends on the reading, so it may not be left empty. */
    public static function meterRequired(ContractVehicle $row): bool
    {
        return in_array($row->rate_type, ['hour', 'km'], true) || (float) $row->extra_rate > 0;
    }

    /** @return array{0: ?string, 1: ?string} */
    private function meter(ContractVehicle $row, string $date, array $data, \Closure $fail): array
    {
        $end = $data['meter_end'] ?? null;
        if ($end === null) {
            if (self::meterRequired($row)) {
                $fail('meter_end', __('Write the meter reading.'));
            }

            return [null, null];
        }
        $start = $data['meter_start'] ?? $this->lastMeter($row, $date);
        if ($start === null) {
            $fail('meter_start', __('First time: write the morning reading too.'));
        }
        if ((float) $end < (float) $start) {
            $fail('meter_end', __('This is less than the morning reading (:n).', ['n' => (float) $start]));
        }
        $used = (float) $end - (float) $start;
        if ($used > self::MAX_PER_DAY[$row->meter_unit]) {
            $fail('meter_end', __('That is :n :u in one day. Please check the reading.', ['n' => $used, 'u' => $row->unitLabel()]));
        }

        return [(string) $start, (string) $end];
    }
}
