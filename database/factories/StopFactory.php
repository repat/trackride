<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Route;
use App\Models\Stop;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Stop>
 */
class StopFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'route_id' => Route::factory(),
            'position' => 1,
            'customer_name' => fake()->name(),
            'customer_phone' => fake()->phoneNumber(),
            'address_line' => fake()->streetAddress(),
            'postal_code' => fake()->postcode(),
            'city' => fake()->city(),
            'country_code' => 'DE',
            'latitude' => 52.5200000,
            'longitude' => 13.4050000,
            'geocode_status' => 'manual',
            'service_duration_minutes' => 30,
            'buffer_minutes' => 0,
            'status' => 'pending',
        ];
    }
}
