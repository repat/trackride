<?php

namespace App\Models\Traits\Relationships;

use App\Models\Company;
use App\Models\Stop;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait TrackingLinkRelationships
{
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function stop(): BelongsTo
    {
        return $this->belongsTo(Stop::class);
    }
}
