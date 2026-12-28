<?php

namespace App\Models;

use App\Enums\VisibilityMode;
use App\Models\Traits\Methods\CompanySettingMethods;
use App\Models\Traits\Relationships\CompanySettingRelationships;
use App\Support\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompanySetting extends Model
{
    use BelongsToCompany, CompanySettingMethods, CompanySettingRelationships, HasFactory;

    protected $fillable = [
        'company_id', 'customer_visibility_default', 'live_location_enabled', 'show_driver_name',
        'location_history_enabled', 'location_retention_days', 'tracking_link_ttl_hours',
        'default_service_duration_minutes', 'default_travel_buffer_minutes', 'contact_phone',
        'contact_url', 'map_tile_url', 'geocoding_enabled', 'mail_enabled', 'mail_host',
        'mail_port', 'mail_encryption', 'mail_username', 'mail_password', 'mail_from_address',
        'mail_from_name',
    ];

    protected function casts(): array
    {
        return [
            'customer_visibility_default' => VisibilityMode::class,
            'live_location_enabled' => 'boolean',
            'show_driver_name' => 'boolean',
            'location_history_enabled' => 'boolean',
            'location_retention_days' => 'integer',
            'tracking_link_ttl_hours' => 'integer',
            'default_service_duration_minutes' => 'integer',
            'default_travel_buffer_minutes' => 'integer',
            'geocoding_enabled' => 'boolean',
            'mail_enabled' => 'boolean',
            'mail_port' => 'integer',
            'mail_password' => 'encrypted',
        ];
    }
}
