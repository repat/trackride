<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Driver;
use App\Models\LocationHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LocationHistory>
 */
class LocationHistoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'driver_id' => Driver::factory(),
            'latitude' => 52.5200000,
            'longitude' => 13.4050000,
            'recorded_at' => now()->subSeconds(5),
            'received_at' => now(),
            'client_event_id' => fake()->uuid(),
        ];
    }
}
