<?php

namespace Database\Factories;

use App\Models\AuditEvent;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditEvent>
 */
class AuditEventFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'actor_type' => 'system',
            'action' => 'test.event',
            'created_at' => now(),
        ];
    }
}
