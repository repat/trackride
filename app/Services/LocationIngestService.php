<?php

namespace App\Services;

use App\Enums\RouteStatus;
use App\Models\CompanySetting;
use App\Models\DriverDevice;
use App\Models\Location;
use App\Models\LocationHistory;
use App\Models\Route;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class LocationIngestService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function ingest(DriverDevice $device, array $data): Location
    {
        $driver = $device->driver;

        $route = $this->resolveActiveRoute($device, $data['route_id'] ?? null);

        $recordedAt = CarbonImmutable::parse($data['recorded_at']);
        if ($recordedAt->gt(now()->addSeconds(300))) {
            throw new UnprocessableEntityHttpException('recorded_at is too far in the future.');
        }

        $receivedAt = now();
        $payload = [
            'driver_id' => $driver->id,
            'company_id' => $driver->company_id,
            'device_id' => $device->id,
            'route_id' => $route->id,
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'accuracy_meters' => $data['accuracy_meters'] ?? null,
            'speed_kmh' => $data['speed_kmh'] ?? null,
            'heading_degrees' => $data['heading_degrees'] ?? null,
            'recorded_at' => $recordedAt,
            'received_at' => $receivedAt,
        ];

        $location = DB::transaction(function () use ($payload, $data, $device, $driver) {
            DB::table('locations')->upsert(
                $payload + ['created_at' => now(), 'updated_at' => now()],
                ['driver_id'],
                ['company_id', 'device_id', 'route_id', 'latitude', 'longitude', 'accuracy_meters', 'speed_kmh', 'heading_degrees', 'recorded_at', 'received_at', 'updated_at']
            );

            $settings = CompanySetting::query()->where('company_id', $driver->company_id)->first();
            if ($settings?->location_history_enabled) {
                try {
                    LocationHistory::create($payload + ['client_event_id' => $data['client_event_id'] ?? null]);
                } catch (QueryException $e) {
                    if (! $this->isUniqueViolation($e)) {
                        throw $e;
                    }
                }
            }

            $device->forceFill([
                'last_seen_at' => now(),
                'last_ip_address' => request()?->ip(),
            ])->saveQuietly();

            return Location::query()->whereKey($driver->id)->firstOrFail();
        });

        return $location;
    }

    protected function resolveActiveRoute(DriverDevice $device, mixed $routeId): Route
    {
        $query = Route::query()
            ->where('driver_id', $device->driver_id)
            ->where('status', RouteStatus::Active);

        if ($routeId !== null) {
            $query->whereKey($routeId);
        }

        $route = $query->orderByDesc('started_at')->first();

        if ($route === null) {
            throw new ConflictHttpException('No active route for this driver. Location updates are only accepted during an active route.');
        }

        return $route;
    }

    protected function isUniqueViolation(QueryException $e): bool
    {
        return str_contains($e->getMessage(), 'Duplicate entry') || (string) $e->errorInfo[1] === '1062';
    }
}
