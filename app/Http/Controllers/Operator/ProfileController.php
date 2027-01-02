<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantServiceCity;
use App\Rules\IndianState;
use App\Services\AuditLogger;
use App\Support\India;
use App\Support\Modules;
use App\Support\Phone;
use App\Support\Tenancy\TenantContext;
use App\Support\Upi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(TenantContext $context): View
    {
        return view('operator.profile', ['tenant' => $context->get()]);
    }

    public function update(Request $request, TenantContext $context, AuditLogger $audit): RedirectResponse
    {
        $tenant = $context->get();
        $request->merge([
            'phone' => Phone::normalize($request->input('phone')),
            'gstin' => $request->filled('gstin') ? strtoupper(trim($request->input('gstin'))) : null,
            'upi_id' => $request->filled('upi_id') ? trim($request->input('upi_id')) : null,
            'pan' => $request->filled('pan') ? strtoupper(trim($request->input('pan'))) : null,
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'legal_name' => ['nullable', 'string', 'max:200'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'gstin' => ['nullable', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/'],
            'pan' => ['nullable', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/'],
            'address_line' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100', new IndianState],
            'pincode' => ['nullable', 'digits:6'],
            'primary_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024', 'dimensions:max_width=2000,max_height=2000'],
            'remove_logo' => ['nullable', 'boolean'],
            'booking_page_enabled' => ['nullable', 'boolean'],
            'notify_customers' => ['nullable', 'boolean'],
            'online_advance_percent' => ['nullable', 'integer', 'in:0,10,20,25,30,50,100'],
            'upi_id' => ['nullable', 'regex:'.Upi::PATTERN],
            'driver_meter' => ['nullable', 'boolean'],
            'about' => ['nullable', 'string', 'max:600'],
            'marketplace_enabled' => ['nullable', 'boolean'],
            'service_cities' => ['nullable', 'string', 'max:2000'],
        ], [
            'phone.regex' => __('Enter a valid 10-digit Indian mobile number.'),
            'gstin.regex' => __('Enter a valid 15-character GSTIN.'),
            'upi_id.regex' => __('Enter a correct UPI ID, for example 9876543210@ybl. You can find it in GPay, PhonePe or Paytm under your profile.'),
            'pan.regex' => __('Enter a valid PAN (e.g. ABCDE1234F).'),
        ]);

        $data['state'] = India::normalizeState($data['state'] ?? null);
        $old = $tenant->only(['name', 'legal_name', 'email', 'phone', 'gstin', 'pan', 'city', 'state']);
        $oldUpi = $tenant->settings['upi_id'] ?? null;
        $settingKeys = ['booking_page_enabled', 'notify_customers', 'online_advance_percent', 'upi_id', 'driver_meter', 'about', 'marketplace_enabled', 'service_cities'];
        $tenant->fill(collect($data)->except(array_merge(['logo', 'remove_logo'], $settingKeys))->all());
        if ($tenant->hasModule(Modules::TAXI)) {
            $cities = $this->cities($data['service_cities'] ?? '');
            if ($request->boolean('marketplace_enabled') && $cities === []) {
                throw ValidationException::withMessages(['service_cities' => __('Add at least one city to list on the marketplace.')]);
            }
            $tenant->marketplace_enabled = $request->boolean('marketplace_enabled');
            $this->syncCities($tenant, $cities);
        }
        $tenant->settings = array_merge($tenant->settings ?? [], [
            'booking_page_enabled' => $request->boolean('booking_page_enabled'),
            'notify_customers' => $request->boolean('notify_customers'),
            'online_advance_percent' => (int) ($data['online_advance_percent'] ?? 0),
            'about' => $data['about'] ?? null,
        ] + ($tenant->hasModule(Modules::TAXI) ? ['upi_id' => $data['upi_id'] ?? null, 'driver_meter' => $request->boolean('driver_meter')] : []));

        if ($request->hasFile('logo')) {
            $previous = $tenant->logo_path;
            $tenant->logo_path = $request->file('logo')->storeAs('logos/'.$tenant->uuid, Str::random(24).'.'.$request->file('logo')->guessExtension(), 'public');
            if ($previous) {
                Storage::disk('public')->delete($previous);
            }
        } elseif ($request->boolean('remove_logo') && $tenant->logo_path) {
            Storage::disk('public')->delete($tenant->logo_path);
            $tenant->logo_path = null;
        }

        $tenant->save();
        $audit->log('tenant.profile_updated', $tenant, $old + ['upi_id' => $oldUpi], $tenant->only(array_keys($old)) + ['upi_id' => $tenant->settings['upi_id'] ?? null]);

        return back()->with('success', __('Business profile saved.'));
    }

    /** @return list<string> unique cities (max 30), normalised from comma/newline separated text */
    private function cities(string $text): array
    {
        return collect(preg_split('/[,\n]+/', $text))->map(fn ($c) => mb_substr(trim(preg_replace('/\s+/', ' ', $c)), 0, 100))
            ->filter(fn ($c) => TenantServiceCity::key($c) !== '')->unique(fn ($c) => TenantServiceCity::key($c))->take(30)->values()->all();
    }

    /** @param list<string> $cities */
    private function syncCities(Tenant $tenant, array $cities): void
    {
        $keys = array_map(fn ($c) => TenantServiceCity::key($c), $cities);
        $tenant->serviceCities()->whereNotIn('city_key', $keys)->delete();
        $existing = $tenant->serviceCities()->pluck('city_key')->all();
        foreach ($cities as $city) {
            if (! in_array(TenantServiceCity::key($city), $existing, true)) {
                $tenant->serviceCities()->create(['city' => $city]);
            }
        }
    }
}
