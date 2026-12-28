<?php

namespace App\Models;

use App\Models\Traits\Methods\LocationMethods;
use App\Models\Traits\Relationships\LocationRelationships;
use App\Support\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    use BelongsToCompany, HasFactory, LocationMethods, LocationRelationships;

    protected $primaryKey = 'driver_id';

    public $incrementing = false;

    protected $fillable = [
        'driver_id', 'company_id', 'device_id', 'route_id', 'latitude', 'longitude',
        'accuracy_meters', 'speed_kmh', 'heading_degrees', 'recorded_at', 'received_at',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'accuracy_meters' => 'float',
            'speed_kmh' => 'decimal:2',
            'heading_degrees' => 'integer',
            'recorded_at' => 'datetime',
            'received_at' => 'datetime',
        ];
    }
}
