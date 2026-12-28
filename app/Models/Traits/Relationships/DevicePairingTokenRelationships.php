<?php

namespace App\Models\Traits\Relationships;

use App\Models\Company;
use App\Models\Driver;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait DevicePairingTokenRelationships
{
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
