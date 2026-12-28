<?php

namespace App\Models;

use App\Enums\GeocodeStatus;
use App\Enums\StopStatus;
use App\Enums\VisibilityMode;
use App\Models\Traits\Methods\StopMethods;
use App\Models\Traits\Relationships\StopRelationships;
use App\Support\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Stop extends Model
{
    use BelongsToCompany, HasFactory, StopMethods, StopRelationships;

    protected $fillable = [
        'company_id', 'route_id', 'position', 'customer_name', 'customer_phone',
        'address_line', 'postal_code', 'city', 'country_code', 'latitude', 'longitude',
        'geocode_status', 'geocoded_at', 'instructions', 'service_duration_minutes',
        'buffer_minutes', 'visibility_mode', 'window_start_at', 'window_end_at', 'status',
        'arrived_at', 'completed_at', 'skipped_at', 'acted_by_device_id',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'geocode_status' => GeocodeStatus::class,
            'geocoded_at' => 'datetime',
            'visibility_mode' => VisibilityMode::class,
            'window_start_at' => 'datetime',
            'window_end_at' => 'datetime',
            'status' => StopStatus::class,
            'arrived_at' => 'datetime',
            'completed_at' => 'datetime',
            'skipped_at' => 'datetime',
            'service_duration_minutes' => 'integer',
            'buffer_minutes' => 'integer',
            'position' => 'integer',
        ];
    }
}
