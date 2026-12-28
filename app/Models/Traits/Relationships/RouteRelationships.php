<?php

namespace App\Models\Traits\Relationships;

use App\Models\Company;
use App\Models\Driver;
use App\Models\Stop;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

trait RouteRelationships
{
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function driverCompany(): HasOneThrough
    {
        return $this->hasOneThrough(Company::class, Driver::class, 'id', 'id', 'driver_id', 'company_id');
    }

    public function stops(): HasMany
    {
        return $this->hasMany(Stop::class)->orderBy('position');
    }
}
