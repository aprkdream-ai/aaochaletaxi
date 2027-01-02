<?php

namespace App\Services\Finance;

use App\Models\Driver;
use App\Models\DriverCashDeposit;
use App\Models\Payment;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Cash from customers that a driver still holds = cash collected − cash handed over to the office. */
class DriverCashService
{
    public function __construct(private AuditLogger $audit) {}

    public function inHand(Driver $driver): string
    {
        return $this->balances($driver->id)->get($driver->id, '0.00');
    }

    /** @return Collection<int, object{driver: Driver, amount: string}> drivers who hold cash, most first */
    public function holders(): Collection
    {
        $balances = $this->balances()->filter(fn (string $a) => (float) $a > 0);
        $drivers = Driver::withTrashed()->whereIn('id', $balances->keys())->get()->keyBy('id');

        return $balances->map(fn (string $amount, int $id) => (object) ['driver' => $drivers[$id], 'amount' => $amount])
            ->sortByDesc(fn ($h) => (float) $h->amount)->values();
    }

    public function deposit(Driver $driver, ?string $amount, User $user): DriverCashDeposit
    {
        return DB::transaction(function () use ($driver, $amount, $user) {
            Driver::withTrashed()->lockForUpdate()->findOrFail($driver->id);
            $held = $this->inHand($driver);
            $amount = $amount !== null ? number_format((float) $amount, 2, '.', '') : $held;
            if ((float) $amount <= 0 || bccomp($amount, $held, 2) === 1) {
                throw ValidationException::withMessages(['cash' => __(':name has :a cash with them.', ['name' => $driver->name, 'a' => Money::format($held)])]);
            }
            $deposit = new DriverCashDeposit(['driver_id' => $driver->id, 'amount' => $amount]);
            $deposit->recorded_by = $user->id;
            $deposit->save();
            $this->audit->log('driver.cash_deposited', $driver, [], ['amount' => $amount]);

            return $deposit;
        });
    }

    /** @return Collection<int, string> driver id => cash in hand */
    private function balances(?int $driverId = null): Collection
    {
        $taken = Payment::query()->where('method', 'cash')->whereNotNull('collected_by_driver_id')
            ->when($driverId, fn ($q) => $q->where('collected_by_driver_id', $driverId))
            ->selectRaw('collected_by_driver_id as id, sum(amount) as total')->groupBy('collected_by_driver_id')->pluck('total', 'id');
        $given = DriverCashDeposit::query()->when($driverId, fn ($q) => $q->where('driver_id', $driverId))
            ->selectRaw('driver_id as id, sum(amount) as total')->groupBy('driver_id')->pluck('total', 'id');

        return $taken->map(fn ($total, $id) => Money::sub(Money::add((float) $total), Money::add((float) ($given[$id] ?? 0))));
    }
}
