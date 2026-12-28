<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Driver;
use App\Models\Route;
use App\Models\RouteImportToken;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RouteImportToken>
 */
class RouteImportTokenFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'driver_id' => Driver::factory(),
            'route_id' => Route::factory(),
            'token_hash' => hash('sha256', fake()->unique()->uuid()),
            'expires_at' => now()->addDay(),
        ];
    }
}
