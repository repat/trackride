<?php

namespace Tests\Feature;

use App\Mail\RouteQrMail;
use App\Models\DriverDevice;
use App\Models\RouteImportToken;
use App\Services\RouteImportService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RouteImportTest extends TestCase
{
    use RefreshDatabase;

    private $company;

    private $admin;

    private $driver;

    private $otherDriver;

    private $route;

    private $stops;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = $this->makeCompany();
        $this->admin = $this->makeUser($this->company, 'admin');
        $this->driver = $this->makeDriver($this->company, ['email' => 'driver-a@example.com']);
        $this->otherDriver = $this->makeDriver($this->company, ['email' => 'driver-b@example.com']);
        $this->makeDevice($this->driver, 'token-a');
        $this->makeDevice($this->otherDriver, 'token-b');
        [$this->route, $this->stops] = $this->makeRouteWithStops($this->company, $this->driver, [
            ['customer_name' => 'Secret Customer A'],
            ['customer_name' => 'Secret Customer B'],
        ], 'scheduled');
    }

    public function test_exchange_by_owning_driver_returns_route_and_marks_used(): void
    {
        $raw = app(RouteImportService::class)->mint($this->route, $this->admin)['raw'];

        $this->withHeaders($this->deviceHeaders('token-a'))
            ->postJson(route('api.v1.device.route-import'), ['token' => $raw])
            ->assertOk()
            ->assertJsonPath('route.id', $this->route->id)
            ->assertJsonPath('route.stops.0.customer_name', 'Secret Customer A');

        $token = RouteImportToken::query()->first();
        $this->assertNotNull($token->used_at);
        $this->assertNotNull($token->used_by_device_id);

        // same device may re-exchange until expiry (idempotent retry)
        $this->withHeaders($this->deviceHeaders('token-a'))
            ->postJson(route('api.v1.device.route-import'), ['token' => $raw])
            ->assertOk()
            ->assertJsonPath('route.id', $this->route->id);
    }

    public function test_other_driver_device_is_rejected_without_route_data(): void
    {
        $raw = app(RouteImportService::class)->mint($this->route, $this->admin)['raw'];

        $response = $this->withHeaders($this->deviceHeaders('token-b'))
            ->postJson(route('api.v1.device.route-import'), ['token' => $raw])
            ->assertForbidden();

        $this->assertStringNotContainsString('Secret Customer A', $response->getContent());
    }

    public function test_used_token_cannot_be_taken_over_by_another_device_of_same_driver(): void
    {
        $service = app(RouteImportService::class);
        $raw = $service->mint($this->route, $this->admin)['raw'];

        $this->withHeaders($this->deviceHeaders('token-a'))
            ->postJson(route('api.v1.device.route-import'), ['token' => $raw])
            ->assertOk();

        // second device for same driver gets 403 on the used token
        $secondDevice = DriverDevice::factory()->create([
            'company_id' => $this->company->id,
            'driver_id' => $this->driver->id,
            'token_hash' => hash('sha256', 'token-a2'),
            'revoked_at' => null,
        ]);

        $this->withHeaders($this->deviceHeaders('token-a2'))
            ->postJson(route('api.v1.device.route-import'), ['token' => $raw])
            ->assertForbidden();
    }

    public function test_expired_revoked_and_unknown_tokens_get_generic_404(): void
    {
        $service = app(RouteImportService::class);
        $raw = $service->mint($this->route, $this->admin)['raw'];

        $this->withHeaders($this->deviceHeaders('token-a'))
            ->postJson(route('api.v1.device.route-import'), ['token' => str_repeat('b', 64)])
            ->assertNotFound()
            ->assertJsonPath('error.code', 'invalid_route_import_token');

        RouteImportToken::query()->update(['expires_at' => now()->subMinute()]);
        $this->withHeaders($this->deviceHeaders('token-a'))
            ->postJson(route('api.v1.device.route-import'), ['token' => $raw])
            ->assertNotFound();

        RouteImportToken::query()->update(['expires_at' => now()->addDay(), 'revoked_at' => now()]);
        $this->withHeaders($this->deviceHeaders('token-a'))
            ->postJson(route('api.v1.device.route-import'), ['token' => $raw])
            ->assertNotFound();
    }

    public function test_rotation_invalidates_previous_qr(): void
    {
        $service = app(RouteImportService::class);
        $first = $service->mint($this->route, $this->admin)['raw'];
        $second = $service->mint($this->route, $this->admin)['raw'];

        $this->withHeaders($this->deviceHeaders('token-a'))
            ->postJson(route('api.v1.device.route-import'), ['token' => $first])
            ->assertNotFound();

        $this->withHeaders($this->deviceHeaders('token-a'))
            ->postJson(route('api.v1.device.route-import'), ['token' => $second])
            ->assertOk();
    }

    public function test_cancelling_route_revokes_import_token(): void
    {
        $raw = app(RouteImportService::class)->mint($this->route, $this->admin)['raw'];
        app(TenantContext::class)->setTenant($this->company->id);

        $this->actingAs($this->admin)
            ->delete(route('routes.destroy', $this->route))
            ->assertRedirect(route('routes.index'));

        $this->assertNotNull(RouteImportToken::query()->first()->revoked_at);

        $this->withHeaders($this->deviceHeaders('token-a'))
            ->postJson(route('api.v1.device.route-import'), ['token' => $raw])
            ->assertNotFound();
    }

    public function test_reassigning_route_to_another_driver_revokes_import_token(): void
    {
        app(RouteImportService::class)->mint($this->route, $this->admin);
        app(TenantContext::class)->setTenant($this->company->id);

        $this->actingAs($this->admin)
            ->put(route('routes.update', $this->route), [
                'driver_id' => $this->otherDriver->id,
                'service_date' => now()->toDateString(),
            ])
            ->assertRedirect(route('routes.show', $this->route));

        $this->assertNotNull(RouteImportToken::query()->first()->revoked_at);
    }

    public function test_qr_payload_contains_only_type_server_url_and_token(): void
    {
        $service = app(RouteImportService::class);
        $raw = $service->mint($this->route, $this->admin)['raw'];
        $payload = json_decode($service->qrPayload($raw), true);

        $this->assertEqualsCanonicalizing(['type', 'server_url', 'token'], array_keys($payload));
        $this->assertSame('route-import', $payload['type']);
        $this->assertStringNotContainsString('Secret Customer A', $service->qrPayload($raw));

        $image = $service->renderQrImage($service->qrPayload($raw));
        $this->assertNotSame('', $image['data']);
        $this->assertContains($image['extension'], ['png', 'svg']);
    }

    public function test_email_endpoint_sends_qr_mail_without_customer_data(): void
    {
        Mail::fake();
        app(TenantContext::class)->setTenant($this->company->id);

        $this->actingAs($this->admin)
            ->post(route('routes.import_token.email', $this->route))
            ->assertRedirect()
            ->assertSessionHas('status');

        Mail::assertSent(RouteQrMail::class, function (RouteQrMail $mail) {
            return $mail->hasTo('driver-a@example.com')
                && count($mail->attachments()) === 1
                && $mail->qrData !== ''
                && ! str_contains(json_encode([$mail->companyName, $mail->driverName, $mail->serviceDate]), 'Secret Customer');
        });
    }

    public function test_email_endpoint_without_driver_email_fails_before_minting(): void
    {
        Mail::fake();
        $this->driver->update(['email' => null]);
        app(TenantContext::class)->setTenant($this->company->id);

        $this->actingAs($this->admin)
            ->post(route('routes.import_token.email', $this->route))
            ->assertSessionHasErrors('driver_email');

        Mail::assertNothingSent();
        $this->assertSame(0, RouteImportToken::query()->count());
    }

    public function test_mail_failure_still_keeps_token_valid_with_download_fallback(): void
    {
        // point company SMTP at a dead port so sending fails fast
        $this->company->settings->update([
            'mail_enabled' => true,
            'mail_host' => '127.0.0.1',
            'mail_port' => 1,
            'mail_encryption' => 'tls',
            'mail_username' => 'sender@example.com',
            'mail_password' => 'secret',
            'mail_from_address' => 'sender@example.com',
        ]);
        app(TenantContext::class)->setTenant($this->company->id);

        $this->actingAs($this->admin)
            ->post(route('routes.import_token.email', $this->route))
            ->assertSessionHasErrors('mail')
            ->assertSessionHas('import_warning');

        // token was still minted and remains exchangeable
        $token = RouteImportToken::query()->first();
        $this->assertNotNull($token);
        $this->assertNull($token->revoked_at);
    }
}
