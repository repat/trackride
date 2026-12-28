<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Driver;
use App\Models\DriverDevice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DriverDevice>
 */
class DriverDeviceFactory extends Factory
{
    public function definition(): array
    {
        $driver = Driver::factory();

        return [
            'company_id' => Company::factory(),
            'driver_id' => $driver,
            'label' => 'Test Phone',
            'token_hash' => hash('sha256', fake()->unique()->slug(4).fake()->uuid()),
            'paired_at' => now(),
            'last_seen_at' => now(),
        ];
    }

    public function revoked(): static
    {
        return $this->state(fn (array $attributes) => ['revoked_at' => now()]);
    }
}
