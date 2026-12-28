<?php

namespace App\Models\Traits\Relationships;

use App\Models\Company;
use App\Models\Driver;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

trait UserRelationships
{
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function driver(): HasOne
    {
        return $this->hasOne(Driver::class, 'user_id');
    }
}
