<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\CustomerVisibilityService;
use App\Services\TrackingTokenService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;

class PublicTrackingController extends Controller
{
    public function __construct(
        private readonly TrackingTokenService $trackingTokens,
        private readonly CustomerVisibilityService $visibility,
    ) {}

    public function show(string $token): JsonResponse
    {
        app(TenantContext::class)->setPublic();

        $link = $this->trackingTokens->resolve($token);

        if ($link === null || $link->stop->route->company?->isSuspended()) {
            return response()->json($this->expiredPayload(), 404);
        }

        $link->load(['stop.route.driver', 'stop.route.company.settings', 'stop.route.stops']);

        return response()->json($this->visibility->payloadForStop($link->stop, $link));
    }

    /**
     * @return array<string, mixed>
     */
    protected function expiredPayload(): array
    {
        return [
            'status' => 'expired',
            'stops_remaining' => null,
            'estimated_arrival' => null,
            'location' => null,
            'company' => [
                'name' => null,
                'contact_phone' => null,
                'contact_url' => null,
            ],
            'driver_display_name' => null,
            'last_updated_at' => null,
            'expires_at' => null,
            'poll_after_seconds' => 0,
        ];
    }
}
