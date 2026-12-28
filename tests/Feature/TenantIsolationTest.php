<?php

namespace Tests\Feature;

use App\Services\TrackingTokenService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_admin_cannot_view_other_company_driver(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $adminA = $this->makeUser($companyA, 'admin');
        $driverB = $this->makeDriver($companyB);

        app(TenantContext::class)->setTenant($companyA->id);
        $this->actingAs($adminA)->get(route('drivers.show', $driverB))->assertNotFound();
    }

    public function test_route_creation_ignores_other_company_driver(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $adminA = $this->makeUser($companyA, 'admin');
        $driverB = $this->makeDriver($companyB);

        app(TenantContext::class)->setTenant($companyA->id);
        $this->actingAs($adminA)
            ->post(route('routes.store'), [
                'driver_id' => $driverB->id,
                'service_date' => now()->toDateString(),
            ])
            ->assertStatus(422);
    }

    public function test_device_cannot_act_on_other_drivers_stop(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $driverA = $this->makeDriver($companyA);
        $driverB = $this->makeDriver($companyB);
        $this->makeDevice($driverA, 'token-a');
        [, $stopsB] = $this->makeRouteWithStops($companyB, $driverB, [[]]);

        app(TenantContext::class)->clear();
        $this->withHeaders($this->deviceHeaders('token-a'))
            ->postJson(route('api.v1.stops.action', [$stopsB[0]->id, 'depart']))
            ->assertForbidden();
    }

    public function test_tracking_token_does_not_cross_companies(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $driverB = $this->makeDriver($companyB);
        [, $stopsB] = $this->makeRouteWithStops($companyB, $driverB, [[]]);

        $raw = app(TrackingTokenService::class)->createForStop($stopsB[0])['raw'];

        // Company A context must not change resolution of B's token (hash pins tenant),
        // but the payload must only contain B-company public info for that stop.
        $this->getJson(route('api.v1.public.tracking', $raw))
            ->assertOk()
            ->assertJsonPath('company.name', $companyB->name)
            ->assertJsonPath('company.name', fn ($value) => $value !== $companyA->name);
    }
}
