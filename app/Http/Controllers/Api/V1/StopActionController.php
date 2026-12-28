<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Stop;
use App\Services\RouteProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StopActionController extends Controller
{
    public function __construct(private readonly RouteProgressService $routeProgress) {}

    public function __invoke(Request $request, Stop $stop, string $action): JsonResponse
    {
        abort_unless(in_array($action, ['depart', 'arrive', 'complete', 'skip'], true), 404);

        $device = $request->attributes->get('device');
        $routeDriverId = $stop->route?->driver_id;
        abort_unless($device !== null && (int) $routeDriverId === (int) $device->driver_id, 403, 'Stop belongs to another driver.');

        $updated = $this->routeProgress->transitionStop($stop, $action, $device);
        $route = $updated->route->load('stops');
        $next = $route->stops->sortBy('position')->first(
            fn ($candidate) => $candidate->position > $updated->position && ! $candidate->isFinal()
        );

        return response()->json([
            'stop' => [
                'id' => $updated->id,
                'status' => $updated->status->value,
            ],
            'next_stop' => $next ? ['id' => $next->id, 'position' => $next->position] : null,
            'stops_remaining' => $next ? $this->routeProgress->stopsRemainingAhead($next) : 0,
        ]);
    }
}
