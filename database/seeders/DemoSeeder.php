<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\CompanySetting;
use App\Models\Driver;
use App\Models\Route;
use App\Models\Stop;
use App\Models\User;
use App\Services\TrackingTokenService;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    /**
     * Fictional demo data for local development only. Never run in production:
     * creates a demo company (admin@example.com / password), a driver with a
     * scheduled route of fictional stops, and prints tracking links.
     */
    public function run(): void
    {
        $company = Company::create([
            'name' => 'Demo Home Care GmbH',
            'slug' => 'demo-home-care',
            'timezone' => 'Europe/Berlin',
            'locale' => 'de',
        ]);

        CompanySetting::create([
            'company_id' => $company->id,
            'customer_visibility_default' => 'live',
            'contact_phone' => '+49 30 123456',
            'map_tile_url' => 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
        ]);

        app(TenantContext::class)->setTenant($company->id);

        User::create([
            'company_id' => $company->id,
            'name' => 'Demo Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'status' => 'active',
        ]);

        $driver = Driver::create([
            'company_id' => $company->id,
            'name' => 'Demo Driver',
            'phone' => '+49 171 1234567',
            'status' => 'active',
        ]);

        $route = Route::create([
            'company_id' => $company->id,
            'driver_id' => $driver->id,
            'title' => 'Demo route',
            'service_date' => now()->toDateString(),
            'status' => 'scheduled',
            'scheduled_start_at' => now()->startOfHour(),
        ]);

        $stops = [
            ['customer_name' => 'Fictional Customer A', 'address_line' => 'Musterstrasse 1', 'latitude' => 52.5200, 'longitude' => 13.4050],
            ['customer_name' => 'Fictional Customer B', 'address_line' => 'Beispielweg 2', 'latitude' => 52.5300, 'longitude' => 13.4150],
            ['customer_name' => 'Fictional Customer C', 'address_line' => 'Demoallee 3', 'latitude' => 52.5400, 'longitude' => 13.4250],
        ];

        $tokens = app(TrackingTokenService::class);
        foreach ($stops as $index => $attributes) {
            $stop = Stop::create([
                'company_id' => $company->id,
                'route_id' => $route->id,
                'position' => $index + 1,
                'postal_code' => '10115',
                'city' => 'Berlin',
                'country_code' => 'DE',
                'geocode_status' => 'manual',
                'service_duration_minutes' => 30,
                'buffer_minutes' => 0,
                'status' => 'pending',
            ] + $attributes);

            $result = $tokens->createForStop($stop);
            $this->command?->info('Stop '.($index + 1).' tracking: '.url('/t/'.$result['raw']));
        }

        $this->command?->info('Demo admin: admin@example.com / password');
        $this->command?->info("Simulate with: php artisan tracker:simulate --route={$route->id} --interval=0");
    }
}
