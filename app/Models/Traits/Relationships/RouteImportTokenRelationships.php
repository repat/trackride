<?php

namespace App\Models\Traits\Relationships;

use App\Models\Company;
use App\Models\Driver;
use App\Models\DriverDevice;
use App\Models\Route;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait RouteImportTokenRelationships
{
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(Route::class);
    }

    public function usedByDevice(): BelongsTo
    {
        return $this->belongsTo(DriverDevice::class, 'used_by_device_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
