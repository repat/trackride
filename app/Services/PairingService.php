<?php

namespace App\Services;

use App\Models\DevicePairingToken;
use App\Models\Driver;
use App\Models\DriverDevice;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class PairingService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function generateRawToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    public function hash(string $rawToken): string
    {
        return hash('sha256', $rawToken);
    }

    public function createPairingToken(Driver $driver, ?User $createdBy = null): string
    {
        $raw = $this->generateRawToken();

        $token = DevicePairingToken::create([
            'company_id' => $driver->company_id,
            'driver_id' => $driver->id,
            'token_hash' => $this->hash($raw),
            'expires_at' => now()->addMinutes(10),
            'created_by' => $createdBy?->id,
        ]);

        $this->audit->log('device.pairing_created', $token, null, $driver->company_id);

        return $raw;
    }

    /**
     * Exchange a pairing token for a long-lived device credential.
     * Latest pairing wins: any other active device for this driver is revoked.
     *
     * @return array{device: DriverDevice, raw: string}
     */
    public function exchange(string $rawToken, ?string $label, ?string $ipAddress): array
    {
        $raw = $this->generateRawToken();

        $device = DB::transaction(function () use ($rawToken, $raw, $label, $ipAddress) {
            $pairing = DevicePairingToken::query()
                ->where('token_hash', $this->hash($rawToken))
                ->lockForUpdate()
                ->first();

            if ($pairing === null || ! $pairing->isUsable()) {
                throw new HttpResponseException(response()->json([
                    'error' => ['code' => 'invalid_pairing_token', 'message' => 'Pairing token is invalid, expired or already used.'],
                ], Response::HTTP_UNAUTHORIZED));
            }

            $driver = Driver::query()->whereKey($pairing->driver_id)->lockForUpdate()->firstOrFail();

            DriverDevice::query()
                ->where('driver_id', $driver->id)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            $device = DriverDevice::create([
                'company_id' => $driver->company_id,
                'driver_id' => $driver->id,
                'label' => $label,
                'token_hash' => $this->hash($raw),
                'paired_at' => now(),
                'last_seen_at' => now(),
                'last_ip_address' => $ipAddress,
            ]);

            $pairing->forceFill(['used_at' => now()])->save();

            return $device;
        });

        $this->audit->log('device.paired', $device, null, $device->company_id);

        return ['device' => $device, 'raw' => $raw];
    }

    public function revokeDevice(DriverDevice $device): void
    {
        if ($device->revoked_at === null) {
            $device->forceFill(['revoked_at' => now()])->save();
            $this->audit->log('device.revoked', $device, null, $device->company_id);
        }
    }

    public function pairingQrPayload(string $rawToken): string
    {
        return json_encode([
            'type' => 'trackride-pairing',
            'server_url' => rtrim(config('app.url'), '/'),
            'token' => $rawToken,
            'expires_at' => CarbonImmutable::now()->addMinutes(10)->toIso8601String(),
        ], JSON_THROW_ON_ERROR);
    }
}
