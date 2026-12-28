<?php

namespace App\Models\Traits\Relationships;

use App\Models\Company;
use App\Models\DriverDevice;
use App\Models\Route;
use App\Models\TrackingLink;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

trait StopRelationships
{
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(Route::class);
    }

    public function trackingLink(): HasOne
    {
        return $this->hasOne(TrackingLink::class);
    }

    public function actedByDevice(): BelongsTo
    {
        return $this->belongsTo(DriverDevice::class, 'acted_by_device_id');
    }
}
