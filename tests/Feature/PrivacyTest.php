<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Services\RouteProgressService;
use App\Services\TrackingTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrivacyTest extends TestCase
{
    use RefreshDatabase;

    private array $world = [];

    protected function setUp(): void
    {
        parent::setUp();

        $company = $this->makeCompany(['customer_visibility_default' => 'live']);
        $driver = $this->makeDriver($company);
        [$route, $stops] = $this->makeRouteWithStops($company, $driver, [
            ['customer_name' => 'Alice A', 'status' => 'completed'],
            ['customer_name' => 'Bob B', 'status' => 'en_route'],
            ['customer_name' => 'Carol C', 'status' => 'pending'],
        ]);

        Location::create([
            'driver_id' => $driver->id,
            'company_id' => $company->id,
            'route_id' => $route->id,
            'latitude' => 52.5200000,
            'longitude' => 13.4050000,
            'recorded_at' => now()->subSeconds(5),
            'received_at' => now(),
        ]);

        $tokens = app(TrackingTokenService::class);
        $raws = [];
        foreach ($stops as $i => $stop) {
            $raws[$i] = $tokens->createForStop($stop)['raw'];
        }

        $this->world = compact('company', 'driver', 'route', 'stops', 'raws');
    }

    public function test_en_route_customer_in_live_mode_sees_location_and_no_other_customers(): void
    {
        $response = $this->getJson(route('api.v1.public.tracking', $this->world['raws'][1]));

        $response->assertOk()
            ->assertJsonPath('status', 'en_route')
            ->assertJsonPath('stops_remaining', 0)
            ->assertJsonPath('location.latitude', 52.52)
            ->assertJsonPath('location.longitude', 13.405);

        $content = $response->getContent();
        $this->assertStringNotContainsString('Alice A', $content);
        $this->assertStringNotContainsString('Carol C', $content);
        $this->assertStringNotContainsString('Demo', $content);
        $this->assertStringNotContainsString($this->world['driver']->name, $content);
    }

    public function test_waiting_customer_gets_queue_but_no_coordinates(): void
    {
        $response = $this->getJson(route('api.v1.public.tracking', $this->world['raws'][2]));

        $response->assertOk()
            ->assertJsonPath('status', 'waiting')
            ->assertJsonPath('stops_remaining', 1)
            ->assertJsonPath('location', null)
            ->assertJsonPath('estimated_arrival.earliest', fn ($value) => is_string($value));
    }

    public function test_live_access_is_revoked_after_arrival_and_completion(): void
    {
        $progress = app(RouteProgressService::class);
        $stopB = $this->world['stops'][1];

        $progress->transitionStop($stopB, 'arrive');
        $this->getJson(route('api.v1.public.tracking', $this->world['raws'][1]))
            ->assertOk()
            ->assertJsonPath('status', 'arrived')
            ->assertJsonPath('location', null);

        $progress->transitionStop($stopB, 'complete');
        $this->getJson(route('api.v1.public.tracking', $this->world['raws'][1]))
            ->assertOk()
            ->assertJsonPath('status', 'completed')
            ->assertJsonPath('location', null);
    }

    public function test_private_mode_hides_queue_and_eta(): void
    {
        $this->world['company']->settings->update(['customer_visibility_default' => 'private']);

        $this->getJson(route('api.v1.public.tracking', $this->world['raws'][2]))
            ->assertOk()
            ->assertJsonPath('stops_remaining', null)
            ->assertJsonPath('estimated_arrival', null)
            ->assertJsonPath('location', null);
    }

    public function test_queue_mode_hides_eta(): void
    {
        $this->world['company']->settings->update(['customer_visibility_default' => 'queue']);

        $this->getJson(route('api.v1.public.tracking', $this->world['raws'][2]))
            ->assertOk()
            ->assertJsonPath('stops_remaining', 1)
            ->assertJsonPath('estimated_arrival', null);
    }

    public function test_invalid_and_revoked_tokens_get_generic_expired_response(): void
    {
        $this->getJson(route('api.v1.public.tracking', str_repeat('a', 64)))
            ->assertNotFound()
            ->assertJsonPath('status', 'expired')
            ->assertJsonPath('location', null);

        $this->world['stops'][2]->trackingLink->update(['revoked_at' => now()]);
        $this->getJson(route('api.v1.public.tracking', $this->world['raws'][2]))
            ->assertNotFound()
            ->assertJsonPath('status', 'expired');
    }

    public function test_customer_tracking_page_renders(): void
    {
        $this->get(route('customer.tracking', $this->world['raws'][1]))
            ->assertOk()
            ->assertSee('tracking-status')
            ->assertSee('data-translations');
    }

    public function test_payload_keys_are_exact_allowlist(): void
    {
        $response = $this->getJson(route('api.v1.public.tracking', $this->world['raws'][1]));

        $this->assertEqualsCanonicalizing(
            ['status', 'stops_remaining', 'estimated_arrival', 'location', 'company', 'driver_display_name', 'last_updated_at', 'expires_at', 'poll_after_seconds'],
            array_keys($response->json())
        );
        $this->assertEqualsCanonicalizing(
            ['name', 'contact_phone', 'contact_url'],
            array_keys($response->json('company'))
        );
    }
}
