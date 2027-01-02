<?php

namespace App\Services\Contracts;

use App\Models\ClientCompany;
use App\Models\Contract;
use App\Models\ContractVehicle;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\AuditLogger;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Company contracts: company + work order + vehicles with their rates. */
class ContractService
{
    public function __construct(private AuditLogger $audit, private TenantContext $context) {}

    /**
     * @param  array<string, mixed>  $data  validated contract fields; client_company_id or a new company in $company
     * @param  array<string, mixed>|null  $company
     * @param  list<array<string, mixed>>  $vehicles
     */
    public function create(array $data, ?array $company, array $vehicles, User $user): Contract
    {
        return DB::transaction(function () use ($data, $company, $vehicles, $user) {
            if ($company) {
                $data['client_company_id'] = ClientCompany::create($company)->id;
            }
            $contract = new Contract($data);
            $contract->created_by = $user->id;
            $contract->status = 'active';
            $contract->save();
            foreach ($vehicles as $i => $row) {
                $this->saveVehicle($contract, new ContractVehicle, $row, "vehicles.$i.");
            }
            $this->audit->log('contract.created', $contract, [], ['company' => $contract->company->name, 'vehicles' => count($vehicles)]);

            return $contract;
        });
    }

    public function update(Contract $contract, array $data, array $company): void
    {
        DB::transaction(function () use ($contract, $data, $company) {
            $old = $contract->only(['work_order_no', 'site', 'gst_mode', 'gst_percent', 'tds_percent', 'payment_days']);
            $contract->company->update($company);
            $contract->update($data);
            $this->audit->log('contract.updated', $contract, $old, $contract->only(array_keys($old)));
        });
    }

    /** @param array<string, mixed> $data validated vehicle row */
    public function saveVehicle(Contract $contract, ContractVehicle $row, array $data, string $errorPrefix = ''): ContractVehicle
    {
        return DB::transaction(function () use ($contract, $row, $data, $errorPrefix) {
            $adding = ! $row->exists;
            if ($adding) {
                $row->contract_id = $contract->id;
            }
            $only = (bool) ($data['only_here'] ?? false);
            unset($data['only_here']);
            if (! $adding) {
                unset($data['vehicle_id']); // its log sheet belongs to this vehicle
            }
            $row->fill($data);
            $row->meter_unit = match ($row->rate_type) {
                'hour' => 'hour', 'km' => 'km', 'monthly' => $row->meter_unit ?: 'none', default => 'none',
            };
            if ($row->rate_type !== 'monthly') {
                $row->extra_rate = 0;
            }
            $vehicle = Vehicle::withTrashed()->lockForUpdate()->findOrFail($row->vehicle_id);
            $row->setRelation('contract', $contract);
            if ($row->until() && $row->until()->lt($row->from())) {
                throw ValidationException::withMessages([$errorPrefix.'ends_on' => __('The last day is before the first day.')]);
            }
            $this->assertFree($row, $errorPrefix);
            $row->save();
            if ($only) {
                $vehicle->forceFill(['is_available' => false])->save();
            }
            $this->audit->log($adding ? 'contract.vehicle_added' : 'contract.vehicle_updated', $contract, [], ['vehicle' => $vehicle->registration_number, 'rate' => $row->rate, 'rate_type' => $row->rate_type]);

            return $row;
        });
    }

    /** Wrongly added vehicle: removed completely, but only while it has no log sheet. */
    public function removeVehicle(ContractVehicle $row): void
    {
        DB::transaction(function () use ($row) {
            if ($row->logs()->exists()) {
                throw ValidationException::withMessages(['vehicle' => __('This vehicle has attendance here. Set its last day instead.')]);
            }
            $reg = $row->vehicle->registration_number;
            $row->delete();
            $this->release([$row->vehicle_id]);
            $this->audit->log('contract.vehicle_removed', $row->contract, ['vehicle' => $reg], []);
        });
    }

    public function close(Contract $contract): void
    {
        DB::transaction(function () use ($contract) {
            $contract->forceFill(['status' => 'closed', 'ends_on' => $contract->ends_on && $contract->ends_on->lte(today()) ? $contract->ends_on : today()])->save();
            $this->release($contract->vehicles()->pluck('vehicle_id')->all());
            $this->audit->log('contract.closed', $contract);
        });
    }

    public function reopen(Contract $contract): void
    {
        DB::transaction(function () use ($contract) {
            $contract->forceFill(['status' => 'active', 'ends_on' => null])->save();
            foreach ($contract->vehicles as $row) {
                $this->assertFree($row->setRelation('contract', $contract));
            }
            $this->audit->log('contract.reopened', $contract);
        });
    }

    /** Vehicles that no longer work on any contract can be booked again. */
    private function release(array $vehicleIds): void
    {
        $busy = ContractVehicle::query()->whereIn('vehicle_id', $vehicleIds)->workingOn(today()->toDateString())->pluck('vehicle_id');
        Vehicle::query()->whereIn('id', array_diff($vehicleIds, $busy->all()))->where('status', 'active')->update(['is_available' => true]);
    }

    /** One vehicle cannot be billed to two contracts for the same day. */
    private function assertFree(ContractVehicle $row, string $errorPrefix = ''): void
    {
        $from = $row->from()->toDateString();
        $to = $row->until()?->toDateString() ?? '9999-12-31';
        $others = ContractVehicle::query()->with('contract.company:id,name')->where('vehicle_id', $row->vehicle_id)
            ->when($row->exists, fn ($q) => $q->whereKeyNot($row->id))
            ->whereHas('contract', fn ($q) => $q->where('status', 'active'))->get();
        foreach ($others as $o) {
            if ($o->from()->toDateString() <= $to && ($o->until()?->toDateString() ?? '9999-12-31') >= $from) {
                throw ValidationException::withMessages([$errorPrefix.'vehicle_id' => __('This vehicle is already working for :c on these dates.', ['c' => $o->contract->company->name])]);
            }
        }
    }
}
