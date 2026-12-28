<?php

namespace App\Models\Traits\Relationships;

use App\Models\Company;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait GeocodeCacheRelationships
{
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
