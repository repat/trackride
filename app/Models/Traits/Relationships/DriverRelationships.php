<?php

namespace App\Models\Traits\Relationships;

use App\Models\Company;
use App\Models\DevicePairingToken;
use App\Models\DriverDevice;
use App\Models\Location;
use App\Models\LocationHistory;
use App\Models\Route;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

trait DriverRelationships
{
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(DriverDevice::class);
    }

    public function activeDevice(): HasOne
    {
        return $this->hasOne(DriverDevice::class)->whereNull('revoked_at');
    }

    public function pairingTokens(): HasMany
    {
        return $this->hasMany(DevicePairingToken::class);
    }

    public function routes(): HasMany
    {
        return $this->hasMany(Route::class);
    }

    public function location(): HasOne
    {
        return $this->hasOne(Location::class);
    }

    public function locationHistories(): HasMany
    {
        return $this->hasMany(LocationHistory::class);
    }
}
