<?php

namespace App\Http\Controllers\Driver;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\ContractVehicle;
use App\Models\Driver;
use App\Models\DriverSettlement;
use App\Models\Payment;
use App\Models\Trip;
use App\Services\Booking\BookingService;
use App\Services\Booking\CollectionService;
use App\Services\Contracts\DayLogService;
use App\Services\Finance\DriverCashService;
use App\Services\Finance\DriverEarningsService;
use App\Services\FleetTripService;
use App\Support\FleetOptions;
use App\Support\Money;
use App\Support\Upi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Mobile-first driver app (PWA). Every action is limited to the logged-in driver's own trips. */
class AppController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    public function home(Request $request): View
    {
        $driver = Driver::query()->where('user_id', $request->user()->id)->first();
        if (! $driver) {
            return view('driver.unlinked');
        }
        $driver->forceFill(['app_seen_at' => now()])->saveQuietly();
        $request->user()->unreadNotifications()->where('data->kind', 'trip_assigned')->update(['read_at' => now()]);

        $base = fn () => Trip::query()->with(['booking.category:id,name', 'vehicle:id,registration_number,make,model', 'department:id,name'])->where('driver_id', $driver->id);

        return view('driver.home', [
            'driver' => $driver,
            'active' => $base()->where('status', 'started')->first(),
            'today' => $base()->where('status', 'assigned')->whereDate('start_at', today())->orderBy('start_at')->get(),
            'upcoming' => $base()->where('status', 'assigned')->whereDate('start_at', '>', today())->orderBy('start_at')->limit(20)->get(),
            'overdue' => $base()->where('status', 'assigned')->whereDate('start_at', '<', today())->orderBy('start_at')->get(),
            // Money the driver has not answered about yet (older trips are left to the office).
            'toCollect' => $base()->where('status', 'completed')->whereNull('payment_skipped_at')->where('completed_at', '>=', now()->subDays(3))
                ->whereHas('booking', fn ($q) => $q->unpaid())->latest('completed_at')->get(),
            'cash' => app(DriverCashService::class)->inHand($driver),
            'dayLogs' => $this->dayLogs($driver),
            'completedToday' => $base()->where('status', 'completed')->whereDate('completed_at', today())->count(),
        ]);
    }

    /** Contract vehicles of this driver: today's card, and missed days of the last week (oldest first). @return list<array<string, mixed>> */
    private function dayLogs(Driver $driver): array
    {
        $service = app(DayLogService::class);
        $from = today()->subDays(DayLogService::DRIVER_DAYS);
        $rows = ContractVehicle::query()->with(['vehicle:id,registration_number', 'contract.company:id,name'])->where('driver_id', $driver->id)
            ->whereHas('contract', fn ($q) => $q->active())->orderBy('id')->get();
        $items = [];
        foreach ($rows as $row) {
            $logs = $row->logs()->whereDate('log_date', '>=', $from->toDateString())->get();
            $days = $service->missingDays($row, $from, today(), $logs);
            $log = $logs->first(fn ($l) => $l->log_date->isToday());
            if ($log && $row->worksOn(today()) && ! DayLogService::billedOn(today()->toDateString(), $row->contract_id)->exists()) {
                $days[] = today();
            }
            foreach ($days as $day) {
                $items[] = ['row' => $row, 'day' => $day, 'log' => $day->isToday() ? $log : null, 'last' => $row->needs() === 'meter' ? $service->lastMeter($row, $day->toDateString()) : null];
            }
        }

        return $items;
    }

    public function history(Request $request): View
    {
        $driver = $this->driver($request);

        return view('driver.history', ['trips' => Trip::query()->with('booking:id,booking_number,pickup_address,drop_address,type,final_total')
            ->where('driver_id', $driver->id)->where('status', 'completed')->latest('completed_at')->paginate(20)]);
    }

    public function show(Request $request, Trip $trip): View
    {
        $this->own($request, $trip);
        if ($trip->isFleet()) {
            $trip->load(['vehicle', 'department']);

            return view('driver.fleet-trip', ['trip' => $trip, 'mapsUrl' => $this->mapsUrl($trip)]);
        }
        $trip->load(['booking.stops', 'booking.category', 'vehicle']);
        $booking = $trip->booking;
        $tenant = $request->user()->tenant;
        $balance = $booking->status === BookingStatus::Completed ? CollectionService::due($booking, $tenant) : null;
        $upi = $balance ? Upi::link($tenant, $balance, $booking) : null;

        return view('driver.trip', [
            'trip' => $trip, 'booking' => $booking, 'mapsUrl' => $this->mapsUrl($trip), 'meter' => $this->usesMeter($request),
            'balance' => $balance, 'qr' => $upi ? Upi::qr($upi) : null,
            'last' => $booking->status === BookingStatus::Completed ? $this->undoablePayment($trip) : null,
        ]);
    }

    public function start(Request $request, Trip $trip, FleetTripService $fleet): RedirectResponse
    {
        $this->own($request, $trip);
        if ($trip->isFleet()) {
            $data = $request->validate(['start_km' => ['required', 'integer', 'min:0', 'max:5000000']]);
            $this->assertNotTooEarly($trip, 'start_km');
            $fleet->start($trip, (int) $data['start_km'], $request->user());

            return redirect()->route('driver.trips.show', $trip)->with('success', __('Trip started. Drive safe!'));
        }
        $data = $request->validate(['otp' => ['required', 'digits:4'], 'start_km' => [$this->usesMeter($request) ? 'required' : 'nullable', 'integer', 'min:0', 'max:5000000']], ['otp.digits' => __('Enter the 4-digit OTP from the customer.')]);
        $this->assertNotTooEarly($trip, 'otp');
        $this->bookings->start($trip->booking, $data['otp'], isset($data['start_km']) ? (int) $data['start_km'] : null, $request->user());

        return redirect()->route('driver.trips.show', $trip)->with('success', __('Trip started. Drive safe!'));
    }

    public function complete(Request $request, Trip $trip, FleetTripService $fleet): RedirectResponse
    {
        $this->own($request, $trip);
        if ($trip->isFleet()) {
            $data = $request->validate(['end_km' => ['required', 'integer', 'min:0', 'max:5000000']]);
            $fleet->complete($trip, (int) $data['end_km'], $request->user());

            return redirect()->route('driver.trips.show', $trip)->with('success', __('Trip completed. Thank you!'));
        }
        $data = $request->validate([
            'end_km' => [$this->usesMeter($request) && $trip->start_km !== null ? 'required' : 'nullable', 'integer', 'min:0', 'max:5000000'],
            'waiting_min' => ['nullable', 'integer', 'min:0', 'max:1440'],
            'tolls' => ['nullable', 'numeric', 'min:0', 'max:100000'], 'parking' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'state_tax' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ]);
        $this->bookings->complete($trip->booking, isset($data['end_km']) ? (int) $data['end_km'] : null, $data, $request->user());

        return redirect()->route('driver.trips.show', $trip)->with('success', __('Trip completed.'));
    }

    /** One tap after the trip: cash received, UPI received, or not received (the office follows up). */
    public function collect(Request $request, Trip $trip, CollectionService $collections): RedirectResponse
    {
        $this->own($request, $trip);
        abort_if($trip->isFleet(), 404);
        $data = $request->validate(['method' => ['required', 'in:cash,upi,none'], 'amount' => ['nullable', 'numeric', 'min:1', 'max:10000000']]);
        $back = redirect()->route('driver.trips.show', $trip);

        if ($data['method'] === 'none') {
            $trip->forceFill(['payment_skipped_at' => now()])->save();

            return $back->with('info', __('OK. Your office will take this payment.'));
        }
        $payment = $collections->collect($trip->booking, $data['method'], $data['amount'] ?? null, $request->user(), $this->driver($request));

        return $back->with('success', __(':a received. Saved.', ['a' => Money::format($payment->amount, 0)]));
    }

    public function undoCollect(Request $request, Trip $trip, CollectionService $collections): RedirectResponse
    {
        $this->own($request, $trip);
        $payment = $this->undoablePayment($trip) ?? throw ValidationException::withMessages(['payment' => __('This entry cannot be undone.')]);
        $collections->undo($payment, $request->user());

        return redirect()->route('driver.trips.show', $trip)->with('info', __('Entry removed. Please choose again.'));
    }

    private function undoablePayment(Trip $trip): ?Payment
    {
        return Payment::query()->where('booking_id', $trip->booking_id)->where('collected_by_driver_id', $trip->driver_id)->where('amount', '>', 0)
            ->where('created_at', '>=', now()->subMinutes(CollectionService::UNDO_MINUTES))->whereDoesntHave('reversal')->latest('id')->first();
    }

    /** Off = the quoted fare is final and drivers never type meter readings. */
    private function usesMeter(Request $request): bool
    {
        return (bool) ($request->user()->tenant->settings['driver_meter'] ?? true);
    }

    public function availability(Request $request): RedirectResponse
    {
        $driver = $this->driver($request);
        if ($driver->is_available && Trip::query()->where('driver_id', $driver->id)->where('status', 'started')->exists()) {
            return back()->with('error', __('Finish your current trip before going off duty.'));
        }
        $driver->forceFill(['is_available' => ! $driver->is_available])->save();

        return back()->with('success', $driver->is_available ? __('You are on duty.') : __('You are off duty. You will not get new trips.'));
    }

    public function earnings(Request $request, DriverEarningsService $earnings): View
    {
        $driver = $this->driver($request);
        $month = $earnings->compute($driver, now()->startOfMonth(), now());
        $last = $earnings->compute($driver, now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth());

        return view('driver.earnings', ['driver' => $driver, 'month' => $month, 'last' => $last, 'payTypes' => FleetOptions::payTypes(), 'cash' => app(DriverCashService::class)->inHand($driver),
            'payouts' => DriverSettlement::query()->where('driver_id', $driver->id)->latest('id')->limit(10)->get()]);
    }

    public function profile(Request $request): View
    {
        $driver = $this->driver($request)->load(['documents', 'branch']);

        return view('driver.profile', ['driver' => $driver, 'docTypes' => FleetOptions::driverDocuments()]);
    }

    /** Polled every ~30 s by the app: unread assignment notifications + active trip state. */
    public function poll(Request $request): JsonResponse
    {
        $driver = $this->driver($request);
        $unread = $request->user()->unreadNotifications()->where('data->kind', 'trip_assigned')->latest()->limit(5)->get();

        return response()->json([
            'new' => $unread->count(),
            'latest' => $unread->first()?->data,
            'on_duty' => $driver->is_available,
            'active_trip' => Trip::query()->where('driver_id', $driver->id)->where('status', 'started')->value('id'),
        ]);
    }

    /** Last known position during a started trip (only the latest point is stored). */
    public function location(Request $request, Trip $trip): JsonResponse
    {
        $this->own($request, $trip);
        abort_unless($trip->status === 'started', 409, 'Trip is not in progress.');
        $data = $request->validate(['lat' => ['required', 'numeric', 'between:6,38'], 'lng' => ['required', 'numeric', 'between:68,98']]); // India bounds
        $trip->forceFill(['last_lat' => $data['lat'], 'last_lng' => $data['lng'], 'last_location_at' => now()])->save();

        return response()->json(['ok' => true]);
    }

    public function pushToken(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:255']]);
        $this->driver($request)->forceFill(['fcm_token' => $data['token']])->save();

        return response()->json(['ok' => true]);
    }

    private function driver(Request $request): Driver
    {
        return Driver::query()->where('user_id', $request->user()->id)->firstOrFail();
    }

    private function assertNotTooEarly(Trip $trip, string $field): void
    {
        if ($trip->start_at->gt(now()->addHours(2))) {
            throw ValidationException::withMessages([$field => __('This trip starts at :t. You can start it up to 2 hours early.', ['t' => $trip->start_at->format('d M h:i A')])]);
        }
    }

    private function own(Request $request, Trip $trip): void
    {
        abort_unless($trip->driver_id === $this->driver($request)->id, 404);
        abort_if($trip->status === 'released', 404);
    }

    private function mapsUrl(Trip $trip): string
    {
        if ($trip->isFleet()) {
            $dest = $trip->status === 'started' ? ($trip->drop_point ?: $trip->pickup_point) : $trip->pickup_point;

            return 'https://www.google.com/maps/dir/?'.http_build_query(['api' => 1, 'destination' => (string) $dest, 'travelmode' => 'driving']);
        }
        $b = $trip->booking;
        $started = $b->status === BookingStatus::Started;
        $dest = $started ? ($b->drop_address ?: $b->pickup_address) : $b->pickup_address;
        $params = ['api' => 1, 'destination' => $dest, 'travelmode' => 'driving'];
        if ($started && $b->stops->isNotEmpty()) {
            $params['waypoints'] = $b->stops->pluck('address')->join('|');
        }

        return 'https://www.google.com/maps/dir/?'.http_build_query($params);
    }
}
