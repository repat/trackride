<?php

namespace App\Models;

use App\Enums\RouteStatus;
use App\Models\Traits\Methods\RouteMethods;
use App\Models\Traits\Relationships\RouteRelationships;
use App\Support\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Route extends Model
{
    use BelongsToCompany, HasFactory, RouteMethods, RouteRelationships;

    protected $fillable = [
        'company_id', 'driver_id', 'title', 'service_date', 'status',
        'scheduled_start_at', 'started_at', 'completed_at', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'service_date' => 'date',
            'status' => RouteStatus::class,
            'scheduled_start_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }
}
