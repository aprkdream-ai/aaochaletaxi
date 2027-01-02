<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\ContractVehicle;
use App\Models\Driver;
use App\Services\Contracts\DayLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/** Driver of a contract vehicle: "worked / stood idle / breakdown" for the day, in one tap. */
class DayLogController extends Controller
{
    public function store(Request $request, int $row, DayLogService $service): RedirectResponse
    {
        $driver = Driver::query()->where('user_id', $request->user()->id)->firstOrFail();
        $vehicle = ContractVehicle::query()->with('contract')->where('driver_id', $driver->id)->findOrFail($row);
        $data = $request->validateWithBag('daylog', [
            'date' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:'.today()->subDays(DayLogService::DRIVER_DAYS)->toDateString()],
            'status' => ['required', 'in:worked,idle,breakdown'], 'meter_start' => ['nullable', 'numeric', 'min:0', 'max:99999999'], 'meter_end' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'quantity' => ['nullable', 'numeric', 'min:0', 'max:5000'], 'remarks' => ['nullable', 'string', 'max:200'], 'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ]);
        try {
            $service->save($vehicle, Carbon::parse($data['date'])->startOfDay(), $data, $request->user(), $driver, $request->file('photo'));
        } catch (ValidationException $e) {
            throw $e->errorBag('daylog');
        }

        return redirect()->route('driver.home')->with('success', __('Saved. Thank you!'));
    }
}
