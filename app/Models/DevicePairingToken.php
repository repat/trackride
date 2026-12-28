<?php

namespace App\Models;

use App\Models\Traits\Methods\DevicePairingTokenMethods;
use App\Models\Traits\Relationships\DevicePairingTokenRelationships;
use App\Support\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DevicePairingToken extends Model
{
    use BelongsToCompany, DevicePairingTokenMethods, DevicePairingTokenRelationships, HasFactory;

    protected $hidden = ['token_hash'];

    protected $fillable = [
        'company_id', 'driver_id', 'token_hash', 'expires_at', 'used_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }
}
