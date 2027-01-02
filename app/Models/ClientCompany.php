<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A company that hires vehicles from the operator on contract (not a user of this software). */
class ClientCompany extends Model
{
    use BelongsToTenant;

    protected $fillable = ['name', 'gstin', 'address', 'state', 'contact_name', 'phone', 'email'];

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }
}
