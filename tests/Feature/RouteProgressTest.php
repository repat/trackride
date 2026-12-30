<?php

namespace Tests\Feature;

use App\Enums\GeocodeStatus;
use App\Enums\RouteStatus;
use App\Enums\StopStatus;
use App\Enums\UserRole;
use App\Enums\VisibilityMode;
use App\Services\RouteProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Tests\TestCase;

class RouteProgressTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_one_active_route_per_driver_but_multiple_routes_per_day(): void
    {
        $company = $this->makeCompany();
        $driver = $this->makeDriver($company);
        [$route1, $stops1] = $this->makeRouteWithStops($company, $driver, [[]], 'scheduled');
        [$route2] = $this->makeRouteWithStops($company, $driver, [[]], 'scheduled');

        $progress = app(RouteProgressService::class);
        $progress->startRoute($route1);

        $this->expectException(ConflictHttpException::class);
        try {
            $progress->startRoute($route2);
        } finally {
            $progress->endRoute($route1);
        }
    }

    public function test_second_route_starts_after_first_completes_same_day(): void
    {
        $company = $this->makeCompany();
        $driver = $this->makeDriver($company);
        [$route1] = $this->makeRouteWithStops($company, $driver, [[]], 'scheduled');
        [$route2] = $this->makeRouteWithStops($company, $driver, [[]], 'scheduled');

        $progress = app(RouteProgressService::class);
        $progress->startRoute($route1);
        $progress->endRoute($route1);
        $started = $progress->startRoute($route2);

        $this->assertSame('active', $started->status->value);
        $this->assertSame($route2->id, $progress->currentRouteForDriver($driver)->id);
    }

    public function test_stop_transitions_and_idempotent_duplicate_actions(): void
    {
        $company = $this->makeCompany();
        $driver = $this->makeDriver($company);
        $this->makeDevice($driver, 'device-token');
        [, $stops] = $this->makeRouteWithStops($company, $driver, [[], []]);

        $this->withHeaders($this->deviceHeaders())
            ->postJson(route('api.v1.stops.action', [$stops[0]->id, 'arrive']))
            ->assertStatus(409);

        $this->withHeaders($this->deviceHeaders())
            ->postJson(route('api.v1.stops.action', [$stops[0]->id, 'depart']))
            ->assertOk()->assertJsonPath('stop.status', 'en_route');

        // duplicate depart is idempotent
        $this->withHeaders($this->deviceHeaders())
            ->postJson(route('api.v1.stops.action', [$stops[0]->id, 'depart']))
            ->assertOk()->assertJsonPath('stop.status', 'en_route');

        $this->withHeaders($this->deviceHeaders())
            ->postJson(route('api.v1.stops.action', [$stops[0]->id, 'arrive']))
            ->assertOk()->assertJsonPath('stop.status', 'arrived');

        $this->withHeaders($this->deviceHeaders())
            ->postJson(route('api.v1.stops.action', [$stops[0]->id, 'complete']))
            ->assertOk()->assertJsonPath('stop.status', 'completed')->assertJsonPath('next_stop.id', $stops[1]->id);

        $this->withHeaders($this->deviceHeaders())
            ->postJson(route('api.v1.stops.action', [$stops[0]->id, 'complete']))
            ->assertOk()->assertJsonPath('stop.status', 'completed');
    }

    public function test_reorder_pending_stops(): void
    {
        $company = $this->makeCompany();
        $driver = $this->makeDriver($company);
        $admin = $this->makeUser($company, 'admin');
        [$route, $stops] = $this->makeRouteWithStops($company, $driver, [[], [], []], 'scheduled');

        $this->actingAs($admin)
            ->post(route('routes.stops.reorder', $route), ['stop_ids' => [$stops[2]->id, $stops[0]->id, $stops[1]->id]])
            ->assertRedirect(route('routes.show', $route));

        $ordered = $route->fresh()->stops->sortBy('position')->values();
        $this->assertSame([$stops[2]->id, $stops[0]->id, $stops[1]->id], $ordered->pluck('id')->all());
    }

    public function test_route_show_page_does_not_nest_stop_forms_inside_reorder_form(): void
    {
        $company = $this->makeCompany();
        $driver = $this->makeDriver($company);
        $admin = $this->makeUser($company, 'admin');
        [$route] = $this->makeRouteWithStops($company, $driver, [[], []]);

        $content = $this->actingAs($admin)
            ->get(route('routes.show', $route))
            ->assertOk()
            ->getContent();

        $reorderPos = strpos($content, 'id="reorder-form"');
        $lastRotatePos = strrpos($content, '/tracking-link');

        $this->assertNotFalse($reorderPos);
        $this->assertNotFalse($lastRotatePos);
        $this->assertGreaterThan($lastRotatePos, $reorderPos, 'Reorder form must follow (not wrap) the per-stop forms.');
    }

    public function test_enum_labels_are_human_readable(): void
    {
        $this->assertSame('En Route', StopStatus::EN_ROUTE->label());
        $this->assertSame('In Service', StopStatus::IN_SERVICE->label());
        $this->assertSame('Not geocoded', GeocodeStatus::NOT_GEOCODED->label());
        $this->assertSame('ETA', VisibilityMode::ETA->label());
        $this->assertSame('Platform Admin', UserRole::PLATFORM_ADMIN->label());
        $this->assertSame('Scheduled', RouteStatus::SCHEDULED->label());
        $this->assertSame('en_route', StopStatus::EN_ROUTE->value);
    }

    public function test_stop_country_must_be_valid_iso_alpha2_and_dropdown_renders(): void
    {
        $company = $this->makeCompany();
        $driver = $this->makeDriver($company);
        $admin = $this->makeUser($company, 'admin');
        [$route] = $this->makeRouteWithStops($company, $driver, [[]], 'scheduled');

        $this->actingAs($admin)
            ->get(route('routes.show', $route))
            ->assertOk()
            ->assertSee('Germany (DE)')
            ->assertSee('value="GB"', false);

        $payload = [
            'customer_name' => 'Test',
            'address_line' => 'High Street 1',
            'postal_code' => 'SW1A 1AA',
            'city' => 'London',
        ];

        $this->actingAs($admin)
            ->post(route('routes.stops.store', $route), $payload + ['country_code' => 'XX'])
            ->assertSessionHasErrors('country_code');

        $this->actingAs($admin)
            ->post(route('routes.stops.store', $route), $payload + ['country_code' => 'GB'])
            ->assertRedirect(route('routes.show', $route));

        $this->assertDatabaseHas('stops', ['route_id' => $route->id, 'country_code' => 'GB']);
    }

    public function test_route_company_always_matches_driver_company(): void
    {
        $company = $this->makeCompany();
        $driver = $this->makeDriver($company);
        [$route] = $this->makeRouteWithStops($company, $driver, [[]]);

        $this->assertSame($company->id, (int) $route->company_id);
        $this->assertSame($company->id, (int) $route->driverCompany->id);
    }
}
