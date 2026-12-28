<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\LocationHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationIngestTest extends TestCase
{
    use RefreshDatabase;

    private $company;

    private $driver;

    private $route;

    protected function setUp(): void
    {
        parent::setUp();
        $this->company = $this->makeCompany();
        $this->driver = $this->makeDriver($this->company);
        $this->makeDevice($this->driver, 'device-token');
        [$this->route] = $this->makeRouteWithStops($this->company, $this->driver, [[]]);
    }

    private function ping(array $overrides = []): array
    {
        return array_merge([
            'latitude' => 52.52,
            'longitude' => 13.405,
            'accuracy_meters' => 10,
            'speed_kmh' => 30,
            'heading_degrees' => 90,
            'recorded_at' => now()->toIso8601String(),
            'route_id' => $this->route->id,
        ], $overrides);
    }

    public function test_latest_location_upserted_and_history_off_by_default(): void
    {
        $this->withHeaders($this->deviceHeaders())
            ->postJson(route('api.v1.device.location'), $this->ping())
            ->assertOk()->assertJsonPath('accepted', true);

        $this->withHeaders($this->deviceHeaders())
            ->postJson(route('api.v1.device.location'), $this->ping(['latitude' => 52.53]))
            ->assertOk();

        $this->assertSame(1, Location::query()->whereKey($this->driver->id)->count());
        $this->assertSame('52.5300000', Location::query()->first()->latitude);
        $this->assertSame(0, LocationHistory::query()->count());
    }

    public function test_history_written_only_when_enabled_and_deduped_by_client_event_id(): void
    {
        $this->company->settings->update(['location_history_enabled' => true]);
        $eventId = '123e4567-e89b-12d3-a456-426614174000';

        $this->withHeaders($this->deviceHeaders())
            ->postJson(route('api.v1.device.location'), $this->ping(['client_event_id' => $eventId]))
            ->assertOk();

        // offline retry of the same event: accepted, but no duplicate history row
        $this->withHeaders($this->deviceHeaders())
            ->postJson(route('api.v1.device.location'), $this->ping(['client_event_id' => $eventId]))
            ->assertOk();

        $this->assertSame(1, LocationHistory::query()->where('client_event_id', $eventId)->count());
    }

    public function test_no_active_route_rejects_pings(): void
    {
        $this->route->update(['status' => 'completed']);

        $this->withHeaders($this->deviceHeaders())
            ->postJson(route('api.v1.device.location'), $this->ping())
            ->assertStatus(409);
    }

    public function test_future_recorded_at_rejected_and_missing_fields_validated(): void
    {
        $this->withHeaders($this->deviceHeaders())
            ->postJson(route('api.v1.device.location'), $this->ping(['recorded_at' => now()->addHour()->toIso8601String()]))
            ->assertUnprocessable();

        $this->withHeaders($this->deviceHeaders())
            ->postJson(route('api.v1.device.location'), ['latitude' => 52.52])
            ->assertUnprocessable();
    }

    public function test_ping_for_other_drivers_route_rejected(): void
    {
        $otherDriver = $this->makeDriver($this->company);
        [$otherRoute] = $this->makeRouteWithStops($this->company, $otherDriver, [[]]);

        $this->withHeaders($this->deviceHeaders())
            ->postJson(route('api.v1.device.location'), $this->ping(['route_id' => $otherRoute->id]))
            ->assertStatus(409);
    }
}
