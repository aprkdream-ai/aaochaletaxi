<?php

namespace App\Models;

use App\Enums\BusinessType;
use App\Enums\KycStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Services\DemoDataService;
use App\Support\Modules;
use Database\Factories\TenantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Tenant extends Model
{
    /** @use HasFactory<TenantFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'slug', 'legal_name', 'email', 'phone', 'gstin', 'pan', 'address_line',
        'city', 'state', 'pincode', 'logo_path', 'primary_color',
    ];

    protected function casts(): array
    {
        return [
            'status' => TenantStatus::class,
            'business_type' => BusinessType::class,
            'marketplace_enabled' => 'boolean',
            'kyc_status' => KycStatus::class,
            'approved_at' => 'datetime',
            'suspended_at' => 'datetime',
            'settings' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Tenant $tenant) {
            $tenant->uuid ??= (string) Str::uuid();
            $tenant->status ??= TenantStatus::Pending;
            $tenant->kyc_status ??= KycStatus::NotSubmitted;
            $tenant->business_type ??= BusinessType::Taxi;
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function roles(): HasMany
    {
        return $this->hasMany(Role::class);
    }

    /** Subscriptions bypass the tenant scope here: the relation itself constrains tenant_id. */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class)->withoutGlobalScopes()->latest('id');
    }

    /** Most recent subscription row (any status). */
    public function latestSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->withoutGlobalScopes()->latestOfMany('id');
    }

    /** Latest subscription that currently grants access (trialing / active / grace). */
    public function usableSubscription(): ?Subscription
    {
        $usable = array_values(array_map(
            fn (SubscriptionStatus $s) => $s->value,
            array_filter(SubscriptionStatus::cases(), fn (SubscriptionStatus $s) => $s->isUsable())
        ));

        return $this->subscriptions()->with('plan')->whereIn('status', $usable)->whereNull('superseded_by')->first();
    }

    public function documents(): HasMany
    {
        return $this->hasMany(TenantDocument::class)->withoutGlobalScopes()->latest('id');
    }

    public function subscriptionPayments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class)->withoutGlobalScopes()->latest('id');
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null;
    }

    /** Owner user = first user holding the owner role (falls back to first operator user). */
    public function ownerUser(): ?User
    {
        $ownerRoleId = Role::query()->forTenant($this->id)->where('slug', 'owner')->value('id');

        return ($ownerRoleId ? $this->users()
            ->whereIn('id', DB::table('role_user')->where('role_id', $ownerRoleId)->select('user_id'))
            ->orderBy('id')->first() : null)
            ?? $this->users()->orderBy('id')->first();
    }

    public function owner(): HasOne
    {
        return $this->hasOne(User::class)->oldestOfMany('id');
    }

    public function isActive(): bool
    {
        return $this->status === TenantStatus::Active;
    }

    public function serviceCities(): HasMany
    {
        return $this->hasMany(TenantServiceCity::class)->orderBy('city');
    }

    /** Listed on the marketplace: active, opted in, taxi module, booking page on, usable subscription. */
    /** The made-up business of the live demo: open to everyone, but not for search engines. */
    public function isSample(): bool
    {
        return in_array($this->email, [DemoDataService::ACTIVE_EMAIL, DemoDataService::PENDING_EMAIL], true);
    }

    public function isMarketplaceListable(): bool
    {
        return $this->isActive() && $this->marketplace_enabled && $this->hasModule(Modules::TAXI)
            && ($this->settings['booking_page_enabled'] ?? true) !== false && $this->usableSubscription() !== null;
    }

    public function businessType(): BusinessType
    {
        return $this->business_type ?? BusinessType::Taxi;
    }

    /** @return list<string> */
    public function modules(): array
    {
        return $this->businessType()->modules();
    }

    public function hasModule(string $module): bool
    {
        return $this->businessType()->hasModule($module);
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'operator';
        $base = Str::limit($base, 60, '');
        $slug = $base;
        $i = 2;

        while (static::withTrashed()->where('slug', $slug)->exists() || in_array($slug, static::RESERVED_SLUGS, true)) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public const RESERVED_SLUGS = [
        'admin', 'app', 'api', 'account', 'driver', 'login', 'logout', 'register', 'o', 'www',
        'about', 'services', 'contact', 'book', 'build', 'storage',
    ];
}
