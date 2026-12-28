<?php

namespace App\Models;

use App\Models\Traits\Methods\GeocodeCacheMethods;
use App\Models\Traits\Relationships\GeocodeCacheRelationships;
use App\Support\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GeocodeCache extends Model
{
    use BelongsToCompany, GeocodeCacheMethods, GeocodeCacheRelationships, HasFactory;

    protected $table = 'geocode_cache';

    protected $fillable = [
        'company_id', 'address_hash', 'latitude', 'longitude', 'provider', 'display_name', 'fetched_at',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'fetched_at' => 'datetime',
        ];
    }
}
