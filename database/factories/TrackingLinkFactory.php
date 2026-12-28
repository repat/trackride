<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Stop;
use App\Models\TrackingLink;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrackingLink>
 */
class TrackingLinkFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'stop_id' => Stop::factory(),
            'token_hash' => hash('sha256', fake()->unique()->uuid()),
        ];
    }
}
