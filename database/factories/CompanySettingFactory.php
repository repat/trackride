<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\CompanySetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CompanySetting>
 */
class CompanySettingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'customer_visibility_default' => 'queue',
            'live_location_enabled' => true,
            'show_driver_name' => false,
            'location_history_enabled' => false,
            'location_retention_days' => 7,
            'default_service_duration_minutes' => 30,
            'default_travel_buffer_minutes' => 10,
            'geocoding_enabled' => false,
            'mail_enabled' => false,
            'mail_port' => 587,
            'mail_encryption' => 'tls',
        ];
    }
}
