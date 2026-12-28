<?php

namespace App\Models\Traits\Relationships;

use App\Models\Company;
use App\Models\Driver;
use App\Models\DriverDevice;
use App\Models\Route;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait LocationHistoryRelationships
{
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(DriverDevice::class, 'device_id');
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(Route::class);
    }
}
