<?php

namespace App\Http\Controllers\Admin;

use App\Enums\GeocodeStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReorderStopsRequest;
use App\Http\Requests\StoreStopRequest;
use App\Http\Requests\UpdateStopRequest;
use App\Models\Route;
use App\Models\Stop;
use App\Services\AuditLogger;
use App\Services\GeocodingService;
use App\Services\RouteProgressService;
use App\Services\TrackingTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StopController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly GeocodingService $geocoding,
        private readonly RouteProgressService $routeProgress,
        private readonly TrackingTokenService $trackingTokens,
    ) {}

    public function store(StoreStopRequest $request, Route $route): RedirectResponse
    {
        $this->authorize('update', $route);
        $data = $request->validated();

        $settings = $route->company->settings;
        $maxPosition = (int) Stop::query()->where('route_id', $route->id)->max('position');

        $stop = Stop::create([
            'company_id' => $route->company_id,
            'route_id' => $route->id,
            'position' => $maxPosition + 1,
            'service_duration_minutes' => $data['service_duration_minutes'] ?? $settings?->default_service_duration_minutes ?? 30,
            'buffer_minutes' => $data['buffer_minutes'] ?? 0,
            'geocode_status' => $data['geocode_status'] ?? $this->statusFromCoordinates($data),
            'status' => 'pending',
        ] + $this->stopFields($data));

        if (($data['latitude'] ?? null) !== null && ($data['longitude'] ?? null) !== null) {
            $stop->forceFill(['geocode_status' => $data['geocode_status'] ?? GeocodeStatus::Manual])->save();
        }

        $this->audit->log('stop.created', $stop, ['route_id' => $route->id], $stop->company_id);

        if ($settings?->geocoding_enabled && ($data['latitude'] ?? null) === null) {
            $this->geocoding->geocodeStop($stop->refresh());
        }

        return redirect()->route('routes.show', $route)->with('status', 'Stop added.');
    }

    public function update(UpdateStopRequest $request, Stop $stop): RedirectResponse
    {
        $this->authorize('update', $stop);
        $data = $request->validated();

        $oldLat = $stop->latitude;
        $oldLng = $stop->longitude;
        $stop->fill($this->stopFields($data));

        if (isset($data['geocode_status']) && $data['geocode_status'] !== '') {
            $stop->geocode_status = $data['geocode_status'];
        } elseif ((string) ($data['latitude'] ?? $oldLat) !== (string) $oldLat || (string) ($data['longitude'] ?? $oldLng) !== (string) $oldLng) {
            $stop->geocode_status = GeocodeStatus::Manual;
        }

        $stop->save();
        $this->audit->log('stop.updated', $stop, ['route_id' => $stop->route_id], $stop->company_id);

        return redirect()->route('routes.show', $stop->route_id)->with('status', 'Stop updated.');
    }

    public function destroy(Stop $stop): RedirectResponse
    {
        $this->authorize('delete', $stop);
        abort_if($stop->status->value !== 'pending', 422, 'Only pending stops can be deleted.');

        $routeId = $stop->route_id;
        $stop->delete();
        $this->audit->log('stop.deleted', $stop, ['route_id' => $routeId], $stop->company_id);

        return redirect()->route('routes.show', $routeId)->with('status', 'Stop deleted.');
    }

    public function reorder(ReorderStopsRequest $request, Route $route): RedirectResponse
    {
        $this->authorize('update', $route);
        $this->routeProgress->reorder($route, $request->validated()['stop_ids']);

        return redirect()->route('routes.show', $route)->with('status', 'Stop order updated.');
    }

    public function geocode(Request $request, Stop $stop): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $stop);
        $this->geocoding->geocodeStop($stop->refresh());

        if ($request->expectsJson()) {
            return response()->json(['stop' => $stop->refresh()]);
        }

        return back()->with('status', 'Geocoding attempted for stop.');
    }

    public function createTrackingLink(Stop $stop): RedirectResponse
    {
        $this->authorize('update', $stop);
        $result = $this->trackingTokens->createForStop($stop);

        return redirect()->route('routes.show', $stop->route_id)
            ->with('tracking_raw', $result['raw'])
            ->with('status', 'Tracking link generated — copy it now, it will not be shown again.');
    }

    public function rotateTrackingLink(Stop $stop): RedirectResponse
    {
        $this->authorize('update', $stop);
        abort_if($stop->trackingLink === null, 404, 'No tracking link exists for this stop.');

        $result = $this->trackingTokens->rotate($stop->trackingLink);

        return redirect()->route('routes.show', $stop->route_id)
            ->with('tracking_raw', $result['raw'])
            ->with('status', 'Tracking link rotated — the old link no longer works.');
    }

    public function revokeTrackingLink(Stop $stop): RedirectResponse
    {
        $this->authorize('update', $stop);
        if ($stop->trackingLink !== null) {
            $this->trackingTokens->revoke($stop->trackingLink);
        }

        return redirect()->route('routes.show', $stop->route_id)->with('status', 'Tracking link revoked.');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function stopFields(array $data): array
    {
        $allowed = [
            'customer_name', 'customer_phone', 'address_line', 'postal_code', 'city',
            'country_code', 'latitude', 'longitude', 'instructions',
            'service_duration_minutes', 'buffer_minutes', 'visibility_mode',
            'window_start_at', 'window_end_at',
        ];

        return array_filter(
            array_intersect_key($data, array_flip($allowed)),
            fn ($value) => $value !== null,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function statusFromCoordinates(array $data): GeocodeStatus
    {
        return isset($data['latitude'], $data['longitude']) ? GeocodeStatus::Manual : GeocodeStatus::NotGeocoded;
    }
}
