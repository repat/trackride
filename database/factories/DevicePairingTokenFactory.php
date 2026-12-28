<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\DevicePairingToken;
use App\Models\Driver;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DevicePairingToken>
 */
class DevicePairingTokenFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'driver_id' => Driver::factory(),
            'token_hash' => hash('sha256', fake()->unique()->uuid()),
            'expires_at' => now()->addMinutes(10),
        ];
    }
}
