<?php

namespace Tests;

use App\Models\Company;
use App\Models\CompanySetting;
use App\Models\Driver;
use App\Models\DriverDevice;
use App\Models\Route;
use App\Models\Stop;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Existing suites assert English UI copy; localization tests switch explicitly.
        app()->setLocale('en');
    }

    protected function makeCompany(array $settings = []): Company
    {
        $company = Company::factory()->create();
        CompanySetting::factory()->create(['company_id' => $company->id] + $settings);
        app(TenantContext::class)->setTenant($company->id);

        return $company->fresh();
    }

    protected function makeUser(Company $company, string $role = 'admin'): User
    {
        return User::factory()->state([
            'company_id' => $company->id,
            'role' => $role,
        ])->create();
    }

    protected function makeDriver(Company $company, array $attributes = []): Driver
    {
        return Driver::factory()->create(['company_id' => $company->id] + $attributes);
    }

    protected function makeDevice(Driver $driver, string $rawToken = 'device-token'): DriverDevice
    {
        app(TenantContext::class)->setTenant($driver->company_id);

        return DriverDevice::factory()->create([
            'company_id' => $driver->company_id,
            'driver_id' => $driver->id,
            'token_hash' => hash('sha256', $rawToken),
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $stopAttributes
     * @return array{0: Route, 1: array<int, Stop>}
     */
    protected function makeRouteWithStops(Company $company, Driver $driver, array $stopAttributes = [], string $status = 'active'): array
    {
        app(TenantContext::class)->setTenant($company->id);

        $route = Route::factory()->create([
            'company_id' => $company->id,
            'driver_id' => $driver->id,
            'service_date' => now()->toDateString(),
            'status' => $status,
            'started_at' => $status === 'active' ? now() : null,
        ]);

        $stops = [];
        foreach ($stopAttributes as $index => $attributes) {
            $stops[] = Stop::factory()->create([
                'company_id' => $company->id,
                'route_id' => $route->id,
                'position' => $index + 1,
            ] + $attributes);
        }

        return [$route, $stops];
    }

    protected function deviceHeaders(string $rawToken = 'device-token'): array
    {
        return ['Authorization' => 'Bearer '.$rawToken];
    }
}
