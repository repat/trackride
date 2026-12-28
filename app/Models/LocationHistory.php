<?php

namespace App\Models;

use App\Models\Traits\Methods\LocationHistoryMethods;
use App\Models\Traits\Relationships\LocationHistoryRelationships;
use App\Support\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LocationHistory extends Model
{
    use BelongsToCompany, HasFactory, LocationHistoryMethods, LocationHistoryRelationships;

    protected $table = 'location_histories';

    protected $fillable = [
        'company_id', 'driver_id', 'device_id', 'route_id', 'latitude', 'longitude',
        'accuracy_meters', 'speed_kmh', 'heading_degrees', 'recorded_at', 'received_at',
        'client_event_id',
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
