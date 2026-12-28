<?php

namespace App\Models;

use App\Models\Traits\Methods\RouteImportTokenMethods;
use App\Models\Traits\Relationships\RouteImportTokenRelationships;
use App\Support\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RouteImportToken extends Model
{
    use BelongsToCompany, HasFactory, RouteImportTokenMethods, RouteImportTokenRelationships;

    protected $hidden = ['token_hash'];

    protected $fillable = [
        'company_id', 'driver_id', 'route_id', 'token_hash', 'expires_at',
        'used_at', 'used_by_device_id', 'revoked_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }
}
