<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiContractTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint(): void
    {
        $this->getJson(route('api.v1.health'))
            ->assertOk()
            ->assertJsonPath('api', 'v1')
            ->assertJsonStructure(['version', 'api', 'edition']);
    }

    public function test_driver_current_route_payload_shape(): void
    {
        $company = $this->makeCompany();
        $driver = $this->makeDriver($company);
        $this->makeDevice($driver, 'device-token');
        [, $stops] = $this->makeRouteWithStops($company, $driver, [[], []]);

        $this->withHeaders($this->deviceHeaders())
            ->getJson(route('api.v1.driver.route.current'))
            ->assertOk()
            ->assertJsonPath('route.current_stop.id', $stops[0]->id)
            ->assertJsonPath('route.next_stop.id', $stops[1]->id)
            ->assertJsonStructure([
                'route' => [
                    'id', 'title', 'service_date', 'status',
                    'current_stop' => ['id', 'position', 'status', 'customer_name', 'address_line', 'latitude', 'longitude'],
                    'next_stop',
                    'stops',
                ],
            ]);
    }

    public function test_driver_current_route_is_null_without_todays_route(): void
    {
        $company = $this->makeCompany();
        $driver = $this->makeDriver($company);
        $this->makeDevice($driver, 'device-token');

        $this->withHeaders($this->deviceHeaders())
            ->getJson(route('api.v1.driver.route.current'))
            ->assertOk()
            ->assertJsonPath('route', null);
    }
}
