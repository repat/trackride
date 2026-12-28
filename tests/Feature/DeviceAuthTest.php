<?php

namespace Tests\Feature;

use App\Models\DevicePairingToken;
use App\Models\DriverDevice;
use App\Services\PairingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeviceAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->company = $this->makeCompany();
        $this->driver = $this->makeDriver($this->company);
        $this->pairing = app(PairingService::class);
    }

    private $company;

    private $driver;

    private PairingService $pairing;

    public function test_pairing_exchange_creates_device_and_token_is_single_use(): void
    {
        $raw = $this->pairing->createPairingToken($this->driver);

        $response = $this->postJson(route('api.v1.device.pair'), [
            'token' => $raw,
            'device_label' => 'Pixel 8',
        ])->assertCreated()->assertJsonStructure(['device_token', 'driver' => ['id', 'name']]);

        $deviceToken = $response->json('device_token');
        $device = DriverDevice::query()->first();
        $this->assertNotNull($device);
        $this->assertSame(hash('sha256', $deviceToken), $device->token_hash);
        $this->assertNotSame($deviceToken, $device->token_hash);
        $this->assertNotNull(DevicePairingToken::query()->first()->used_at);

        $this->postJson(route('api.v1.device.pair'), ['token' => $raw])->assertUnauthorized();
    }

    public function test_expired_pairing_token_is_rejected(): void
    {
        $raw = $this->pairing->createPairingToken($this->driver);
        DevicePairingToken::query()->update(['expires_at' => now()->subMinute()]);

        $this->postJson(route('api.v1.device.pair'), ['token' => $raw])->assertUnauthorized();
    }

    public function test_new_pairing_revokes_previous_active_device(): void
    {
        $old = $this->makeDevice($this->driver, 'old-token');
        $raw = $this->pairing->createPairingToken($this->driver);

        $this->postJson(route('api.v1.device.pair'), ['token' => $raw])->assertCreated();

        $this->assertNotNull($old->fresh()->revoked_at);
    }

    public function test_revoked_device_cannot_submit_location(): void
    {
        $device = $this->makeDevice($this->driver, 'revoked-token');
        $device->update(['revoked_at' => now()]);

        $this->withHeaders($this->deviceHeaders('revoked-token'))
            ->postJson(route('api.v1.device.location'), [
                'latitude' => 52.52,
                'longitude' => 13.405,
                'recorded_at' => now()->toIso8601String(),
            ])
            ->assertUnauthorized();
    }
}
