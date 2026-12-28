<?php

namespace App\Console\Commands;

use App\Models\DriverDevice;
use App\Models\Route;
use App\Services\LocationIngestService;
use App\Services\RouteProgressService;
use App\Support\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class TrackerSimulate extends Command
{
    protected $signature = 'tracker:simulate {--route= : Route ID to simulate} {--interval=1 : Seconds between pings (0 = immediate)}';

    protected $description = 'Simulate a driver progressing a route (local/testing only, fictional movement between stop coordinates)';

    public function handle(RouteProgressService $routes, LocationIngestService $locations): int
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->error('tracker:simulate only runs in local/testing environments.');

            return self::FAILURE;
        }

        $routeId = $this->option('route');
        $route = Route::query()
            ->when($routeId, fn ($query) => $query->whereKey($routeId))
            ->with(['driver', 'stops', 'company'])
            ->orderByDesc('id')
            ->first();

        if ($route === null) {
            $this->error('No route found. Create a route with stops first (or pass --route=ID).');

            return self::FAILURE;
        }

        app(TenantContext::class)->setTenant((int) $route->company_id);
        $interval = max(0, (int) $this->option('interval'));

        $device = DriverDevice::query()
            ->where('driver_id', $route->driver_id)
            ->whereNull('revoked_at')
            ->first();

        if ($device === null) {
            $device = DriverDevice::create([
                'company_id' => $route->company_id,
                'driver_id' => $route->driver_id,
                'label' => 'Simulator',
                'token_hash' => hash('sha256', bin2hex(random_bytes(16))),
                'paired_at' => now(),
                'last_seen_at' => now(),
            ]);
            $this->warn('Created simulator device (no paired device existed).');
        }

        $routes->startRoute($route);
        $this->info("Started route #{$route->id} for driver {$route->driver->name}");

        $previous = null;
        foreach ($route->stops->sortBy('position') as $stop) {
            $targetLat = (float) ($stop->latitude ?? 52.52);
            $targetLng = (float) ($stop->longitude ?? 13.405);
            $fromLat = $previous['lat'] ?? $targetLat;
            $fromLng = $previous['lng'] ?? $targetLng;

            $routes->transitionStop($stop, 'depart', $device);
            $this->line("Departed to stop #{$stop->position} ({$stop->customer_name})");

            for ($i = 1; $i <= 3; $i++) {
                $locations->ingest($device, [
                    'latitude' => $fromLat + ($targetLat - $fromLat) * ($i / 3),
                    'longitude' => $fromLng + ($targetLng - $fromLng) * ($i / 3),
                    'accuracy_meters' => 15.0,
                    'speed_kmh' => 28.00,
                    'heading_degrees' => 90,
                    'recorded_at' => now()->toIso8601String(),
                    'route_id' => $route->id,
                    'client_event_id' => (string) Str::uuid(),
                ]);
                if ($interval > 0) {
                    sleep($interval);
                }
            }

            $routes->transitionStop($stop, 'arrive', $device);
            $routes->transitionStop($stop, 'complete', $device);
            $this->info("Completed stop #{$stop->position}");

            $previous = ['lat' => $targetLat, 'lng' => $targetLng];
        }

        $routes->endRoute($route);
        $this->info('Route completed.');

        return self::SUCCESS;
    }
}
