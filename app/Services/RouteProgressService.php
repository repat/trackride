<?php

namespace App\Services;

use App\Enums\RouteStatus;
use App\Enums\StopStatus;
use App\Models\Driver;
use App\Models\DriverDevice;
use App\Models\Route;
use App\Models\Stop;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class RouteProgressService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function startRoute(Route $route): Route
    {
        return DB::transaction(function () use ($route) {
            $driver = Driver::query()->whereKey($route->driver_id)->lockForUpdate()->firstOrFail();

            $fresh = Route::query()->whereKey($route->id)->lockForUpdate()->firstOrFail();

            if ($fresh->status === RouteStatus::ACTIVE) {
                return $fresh;
            }

            if (! in_array($fresh->status, [RouteStatus::DRAFT, RouteStatus::SCHEDULED], true)) {
                throw new ConflictHttpException('Route cannot be started from its current status.');
            }

            $anotherActive = Route::query()
                ->where('driver_id', $driver->id)
                ->where('status', RouteStatus::ACTIVE)
                ->whereKeyNot($fresh->id)
                ->exists();

            if ($anotherActive) {
                throw new ConflictHttpException('Driver already has an active route.');
            }

            $fresh->forceFill([
                'status' => RouteStatus::ACTIVE,
                'started_at' => $fresh->started_at ?? now(),
            ])->save();

            $this->audit->log('route.started', $fresh, null, $fresh->company_id);

            return $fresh;
        });
    }

    public function endRoute(Route $route): Route
    {
        return DB::transaction(function () use ($route) {
            $fresh = Route::query()->whereKey($route->id)->lockForUpdate()->firstOrFail();

            if ($fresh->status === RouteStatus::COMPLETED) {
                return $fresh;
            }

            $fresh->forceFill([
                'status' => RouteStatus::COMPLETED,
                'completed_at' => $fresh->completed_at ?? now(),
            ])->save();

            $this->audit->log('route.completed', $fresh, null, $fresh->company_id);

            return $fresh;
        });
    }

    public function transitionStop(Stop $stop, string $action, ?DriverDevice $device = null): Stop
    {
        $transitions = [
            'depart' => [StopStatus::EN_ROUTE, [StopStatus::PENDING]],
            'arrive' => [StopStatus::ARRIVED, [StopStatus::EN_ROUTE]],
            'complete' => [StopStatus::COMPLETED, [StopStatus::ARRIVED, StopStatus::IN_SERVICE]],
            'skip' => [StopStatus::SKIPPED, [StopStatus::PENDING, StopStatus::EN_ROUTE]],
        ];

        if (! isset($transitions[$action])) {
            throw new ConflictHttpException('Unknown stop action.');
        }

        [$target, $allowedFrom] = $transitions[$action];

        return DB::transaction(function () use ($stop, $action, $device, $target, $allowedFrom) {
            $route = Route::query()->whereKey($stop->route_id)->lockForUpdate()->firstOrFail();
            $fresh = Stop::query()->whereKey($stop->id)->lockForUpdate()->firstOrFail();

            if ($fresh->status === $target) {
                return $fresh;
            }

            if (! in_array($fresh->status, $allowedFrom, true)) {
                throw new ConflictHttpException("Cannot {$action} a stop in status {$fresh->status->value}.");
            }

            $updates = [
                'status' => $target,
                'acted_by_device_id' => $device?->id ?? $fresh->acted_by_device_id,
            ];

            if ($target === StopStatus::ARRIVED) {
                $updates['arrived_at'] = now();
            }
            if ($target === StopStatus::COMPLETED) {
                $updates['completed_at'] = now();
            }
            if ($target === StopStatus::SKIPPED) {
                $updates['skipped_at'] = now();
            }

            $fresh->forceFill($updates)->save();

            $this->audit->log("stop.{$action}", $fresh, ['route_id' => $route->id], $fresh->company_id);

            return $fresh;
        });
    }

    /**
     * Reorder pending stops among the position slots currently held by pending stops.
     *
     * @param  array<int, int>  $orderedStopIds
     */
    public function reorder(Route $route, array $orderedStopIds): Route
    {
        DB::transaction(function () use ($route, $orderedStopIds) {
            $lockedRoute = Route::query()->whereKey($route->id)->lockForUpdate()->firstOrFail();

            $pending = Stop::query()
                ->where('route_id', $lockedRoute->id)
                ->where('status', StopStatus::PENDING)
                ->orderBy('position')
                ->lockForUpdate()
                ->get();

            $pendingIds = $pending->pluck('id')->map(fn ($id) => (int) $id)->all();
            $requested = array_map('intval', $orderedStopIds);

            sort($pendingIds);
            $sortedRequested = $requested;
            sort($sortedRequested);

            if ($pendingIds !== $sortedRequested) {
                throw new ConflictHttpException('Reorder must list exactly the pending stops of this route.');
            }

            $slots = $pending->pluck('position')->all();

            // Two-phase update via a high offset so UNIQUE(route_id, position)
            // is never violated mid-shuffle.
            foreach ($requested as $index => $stopId) {
                Stop::query()->whereKey($stopId)->update(['position' => 1_000_000 + $index]);
            }

            foreach ($requested as $index => $stopId) {
                Stop::query()->whereKey($stopId)->update(['position' => $slots[$index]]);
            }
        });

        $this->audit->log('route.reordered', $route, null, $route->company_id);

        return $route->fresh(['stops']);
    }

    public function currentRouteForDriver(Driver $driver): ?Route
    {
        $active = Route::query()
            ->where('driver_id', $driver->id)
            ->where('status', RouteStatus::ACTIVE)
            ->with('stops')
            ->orderByDesc('started_at')
            ->first();

        if ($active !== null) {
            return $active;
        }

        return Route::query()
            ->where('driver_id', $driver->id)
            ->where('status', RouteStatus::SCHEDULED)
            ->whereDate('service_date', now()->toDateString())
            ->with('stops')
            ->orderByRaw('scheduled_start_at IS NULL, scheduled_start_at ASC')
            ->orderBy('id')
            ->first();
    }

    public function stopsRemainingAhead(Stop $stop): int
    {
        if ($stop->isFinal()) {
            return 0;
        }

        return Stop::query()
            ->where('route_id', $stop->route_id)
            ->where('position', '<', $stop->position)
            ->whereNotIn('status', [StopStatus::COMPLETED, StopStatus::SKIPPED, StopStatus::CANCELLED])
            ->count();
    }

    /**
     * @return Collection<int, Stop>
     */
    public function orderedStops(Route $route): Collection
    {
        return $route->stops()->orderBy('position')->get();
    }
}
