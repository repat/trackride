<?php

namespace Tests\Feature;

use App\Models\GeocodeCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeocodingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->company = $this->makeCompany(['geocoding_enabled' => true]);
        $this->admin = $this->makeUser($this->company, 'admin');
        $driver = $this->makeDriver($this->company);
        [, $stops] = $this->makeRouteWithStops($this->company, $driver, [
            ['latitude' => null, 'longitude' => null, 'geocode_status' => 'not_geocoded', 'address_line' => 'Musterstrasse 1', 'postal_code' => '10115', 'city' => 'Berlin'],
            ['latitude' => null, 'longitude' => null, 'geocode_status' => 'not_geocoded', 'address_line' => 'Musterstrasse 1', 'postal_code' => '10115', 'city' => 'Berlin'],
        ], 'scheduled');
        $this->stops = $stops;
    }

    private $company;

    private $admin;

    private array $stops;

    public function test_successful_geocode_stores_coordinates_and_caches(): void
    {
        Http::fake([
            '*' => Http::response([['lat' => '52.5200000', 'lon' => '13.4050000', 'display_name' => 'Musterstrasse 1, Berlin']], 200),
        ]);

        $this->actingAs($this->admin)
            ->postJson(route('stops.geocode', $this->stops[0]))
            ->assertOk()
            ->assertJsonPath('stop.geocode_status', 'geocoded')
            ->assertJsonPath('stop.latitude', '52.5200000');

        $this->assertSame(1, GeocodeCache::query()->where('company_id', $this->company->id)->count());

        // second identical address: cache hit, no second outbound request
        $this->actingAs($this->admin)
            ->postJson(route('stops.geocode', $this->stops[1]))
            ->assertOk()
            ->assertJsonPath('stop.geocode_status', 'geocoded');

        Http::assertSentCount(1);
    }

    public function test_provider_failure_marks_failed_without_blocking(): void
    {
        Http::fake(['*' => Http::response('boom', 500)]);

        $this->actingAs($this->admin)
            ->postJson(route('stops.geocode', $this->stops[0]))
            ->assertOk()
            ->assertJsonPath('stop.geocode_status', 'failed');

        $this->assertNull($this->stops[0]->fresh()->latitude);
    }

    public function test_disabled_geocoding_makes_no_requests(): void
    {
        $this->company->settings->update(['geocoding_enabled' => false]);
        Http::fake();

        $this->actingAs($this->admin)
            ->postJson(route('stops.geocode', $this->stops[0]))
            ->assertOk();

        Http::assertSentCount(0);
        $this->assertSame('not_geocoded', $this->stops[0]->fresh()->geocode_status->value);
    }

    public function test_pinned_coordinates_persist_on_stop_update(): void
    {
        $this->actingAs($this->admin)
            ->patch(route('stops.update', $this->stops[0]), [
                'customer_name' => $this->stops[0]->customer_name,
                'address_line' => 'Musterstrasse 1',
                'postal_code' => '10115',
                'city' => 'Berlin',
                'latitude' => 52.5100000,
                'longitude' => 13.4000000,
                'geocode_status' => 'pinned',
            ])
            ->assertRedirect(route('routes.show', $this->stops[0]->route_id));

        $fresh = $this->stops[0]->fresh();
        $this->assertSame('pinned', $fresh->geocode_status->value);
        $this->assertSame('52.5100000', $fresh->latitude);
    }
}
