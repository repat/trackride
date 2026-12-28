<?php

namespace App\Models;

use App\Models\Traits\Methods\DriverDeviceMethods;
use App\Models\Traits\Relationships\DriverDeviceRelationships;
use App\Support\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DriverDevice extends Model
{
    use BelongsToCompany, DriverDeviceMethods, DriverDeviceRelationships, HasFactory;

    protected $hidden = ['token_hash'];

    protected $fillable = [
        'company_id', 'driver_id', 'label', 'token_hash', 'paired_at',
        'last_seen_at', 'last_ip_address', 'expires_at', 'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'paired_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }
}
