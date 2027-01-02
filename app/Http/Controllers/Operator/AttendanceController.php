<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\ContractVehicle;
use App\Models\VehicleDayLog;
use App\Services\Contracts\DayLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** One day, all contract vehicles: the office fills what drivers did not. */
class AttendanceController extends Controller
{
    public function __construct(private DayLogService $service) {}

    public function index(Request $request): View
    {
        $d = $request->validate(['date' => ['nullable', 'date']]);
        $day = isset($d['date']) ? Carbon::parse($d['date'])->startOfDay() : today();
        $day = $day->isFuture() ? today() : $day;
        $rows = $this->rows($day);
        $billed = DayLogService::billedOn($day->toDateString())->pluck('contract_id')->all();
        $logs = VehicleDayLog::query()->whereIn('contract_vehicle_id', $rows->pluck('id'))->whereDate('log_date', $day->toDateString())->get()->keyBy('contract_vehicle_id');

        return view('operator.contracts.attendance', [
            'day' => $day, 'rows' => $rows->groupBy('contract_id'), 'logs' => $logs, 'billed' => $billed,
            'last' => $rows->filter(fn ($r) => $r->needs() === 'meter')->mapWithKeys(fn ($r) => [$r->id => $this->service->lastMeter($r, $day->toDateString())]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:today'], 'logs' => ['required', 'array', 'max:500'],
            'logs.*.status' => ['nullable', 'in:worked,idle,breakdown'], 'logs.*.meter_start' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'logs.*.meter_end' => ['nullable', 'numeric', 'min:0', 'max:99999999'], 'logs.*.quantity' => ['nullable', 'numeric', 'min:0', 'max:5000'], 'logs.*.remarks' => ['nullable', 'string', 'max:200'],
        ]);
        $day = Carbon::parse($data['date'])->startOfDay();
        $billed = DayLogService::billedOn($day->toDateString())->pluck('contract_id')->all();
        $entries = array_filter($data['logs'], fn ($l) => filled($l['status'] ?? null));
        $rows = $this->rows($day)->whereIn('id', array_keys($entries))->whereNotIn('contract_id', $billed);
        DB::transaction(function () use ($rows, $entries, $day, $request) {
            foreach ($rows as $row) {
                $this->service->save($row, $day, $entries[$row->id], $request->user(), prefix: "logs.{$row->id}.");
            }
        });

        return redirect()->route('operator.attendance.index', ['date' => $day->toDateString()])
            ->with('success', trans_choice('{0} Nothing was selected.|{1} Attendance of 1 vehicle saved.|[2,*] Attendance of :n vehicles saved.', $rows->count(), ['n' => $rows->count()]));
    }

    public function photo(VehicleDayLog $log): StreamedResponse
    {
        abort_unless($log->photo_path && Storage::disk(DayLogService::DISK)->exists($log->photo_path), 404);

        return Storage::disk(DayLogService::DISK)->response($log->photo_path, null, ['Cache-Control' => 'private, max-age=600']);
    }

    private function rows(Carbon $day)
    {
        return ContractVehicle::query()->with(['contract.company:id,name', 'vehicle', 'driver:id,name'])->workingOn($day->toDateString())->orderBy('contract_id')->orderBy('id')->get();
    }
}
