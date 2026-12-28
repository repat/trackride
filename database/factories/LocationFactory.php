<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Driver;
use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'driver_id' => Driver::factory(),
            'company_id' => Company::factory(),
            'latitude' => 52.5200000,
            'longitude' => 13.4050000,
            'accuracy_meters' => 12.5,
            'speed_kmh' => 24.00,
            'heading_degrees' => 90,
            'recorded_at' => now()->subSeconds(5),
            'received_at' => now(),
        ];
    }
}
