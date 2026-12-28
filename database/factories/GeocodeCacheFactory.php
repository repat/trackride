<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\GeocodeCache;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GeocodeCache>
 */
class GeocodeCacheFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'address_hash' => hash('sha256', fake()->unique()->slug(3)),
            'latitude' => 52.5200000,
            'longitude' => 13.4050000,
            'provider' => 'nominatim',
            'fetched_at' => now(),
        ];
    }
}
