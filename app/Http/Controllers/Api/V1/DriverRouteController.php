<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\RouteImportRequest;
use App\Models\Route;
use App\Services\RouteImportService;
use App\Services\RouteProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DriverRouteController extends Controller
{
    public function __construct(
        private readonly RouteProgressService $routeProgress,
        private readonly RouteImportService $routeImport,
    ) {}

    public function import(RouteImportRequest $request): JsonResponse
    {
        $device = $request->attributes->get('device');
        $route = $this->routeImport->exchange($device, $request->validated()['token']);

        return response()->json([
            'route' => $this->routePayload($route),
            'server_time' => now()->toIso8601String(),
        ]);
    }

    public function current(Request $request): JsonResponse
    {
        $driver = $request->attributes->get('driver');
        $route = $this->routeProgress->currentRouteForDriver($driver);

        if ($route === null) {
            return response()->json(['route' => null, 'server_time' => now()->toIso8601String()]);
        }

        return response()->json([
            'route' => $this->routePayload($route),
            'server_time' => now()->toIso8601String(),
        ]);
    }

    public function start(Request $request, Route $route): JsonResponse
    {
        $this->assertOwnsRoute($request, $route);
        $route = $this->routeProgress->startRoute($route->load('stops'));

        return response()->json(['route' => $this->routePayload($route)]);
    }

    public function end(Request $request, Route $route): JsonResponse
    {
        $this->assertOwnsRoute($request, $route);
        $route = $this->routeProgress->endRoute($route->load('stops'));

        return response()->json(['route' => $this->routePayload($route)]);
    }

    protected function assertOwnsRoute(Request $request, Route $route): void
    {
        $device = $request->attributes->get('device');
        abort_unless($device !== null && (int) $route->driver_id === (int) $device->driver_id, 403, 'Route belongs to another driver.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function routePayload(Route $route): array
    {
        $route->loadMissing('stops');
        $stops = $route->stops->sortBy('position')->values();
        $current = $stops->first(fn ($stop) => ! $stop->isFinal());
        $next = $current ? $stops->first(fn ($stop) => $stop->position > $current->position && ! $stop->isFinal()) : null;

        return [
            'id' => $route->id,
            'title' => $route->title,
            'service_date' => $route->service_date->toDateString(),
            'status' => $route->status->value,
            'scheduled_start_at' => $route->scheduled_start_at?->toIso8601String(),
            'started_at' => $route->started_at?->toIso8601String(),
            'current_stop' => $current ? $this->stopPayload($current) : null,
            'next_stop' => $next ? $this->stopPayload($next) : null,
            'stops' => $stops->map(fn ($stop) => $this->stopPayload($stop))->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function stopPayload($stop): array
    {
        return [
            'id' => $stop->id,
            'position' => $stop->position,
            'status' => $stop->status->value,
            'customer_name' => $stop->customer_name,
            'customer_phone' => $stop->customer_phone,
            'address_line' => $stop->address_line,
            'postal_code' => $stop->postal_code,
            'city' => $stop->city,
            'country_code' => $stop->country_code,
            'latitude' => $stop->latitude !== null ? (float) $stop->latitude : null,
            'longitude' => $stop->longitude !== null ? (float) $stop->longitude : null,
            'instructions' => $stop->instructions,
            'service_duration_minutes' => $stop->service_duration_minutes,
        ];
    }
}
