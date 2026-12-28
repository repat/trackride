<?php

namespace App\Models\Traits\Relationships;

use App\Models\CompanySetting;
use App\Models\Driver;
use App\Models\Route;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

trait CompanyRelationships
{
    public function settings(): HasOne
    {
        return $this->hasOne(CompanySetting::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function drivers(): HasMany
    {
        return $this->hasMany(Driver::class);
    }

    public function routes(): HasMany
    {
        return $this->hasMany(Route::class);
    }

    public function routesThroughDrivers(): HasManyThrough
    {
        return $this->hasManyThrough(Route::class, Driver::class);
    }
}
