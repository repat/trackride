<?php

namespace App\Services;

use App\Enums\StopStatus;
use App\Enums\VisibilityMode;
use App\Models\CompanySetting;
use App\Models\Location;
use App\Models\Stop;
use App\Models\TrackingLink;
use Carbon\CarbonImmutable;

class CustomerVisibilityService
{
    public function __construct(private readonly RouteProgressService $routeProgress) {}

    /**
     * Build the privacy-filtered customer payload. This is the ONLY place
     * coordinates may enter a customer response (see plan §6.2).
     *
     * @return array<string, mixed>
     */
    public function payloadForStop(Stop $stop, ?TrackingLink $link = null): array
    {
        $route = $stop->route;
        $company = $route->company;
        $settings = $company?->settings ?? new CompanySetting([
            'customer_visibility_default' => VisibilityMode::QUEUE,
            'live_location_enabled' => true,
            'default_travel_buffer_minutes' => 10,
        ]);

        $level = $this->effectiveLevel($stop, $settings);
        $stopsRemaining = $stop->isFinal() ? 0 : $this->routeProgress->stopsRemainingAhead($stop);
        $latestLocation = Location::query()->whereKey($route->driver_id)->first();

        return [
            'status' => $this->customerStatus($stop),
            'stops_remaining' => $level >= $this->level(VisibilityMode::QUEUE) ? $stopsRemaining : null,
            'estimated_arrival' => $level >= $this->level(VisibilityMode::ETA) ? $this->estimatedArrival($stop, $settings) : null,
            'location' => $level >= $this->level(VisibilityMode::LIVE) && $this->maySeeLocation($stop, $latestLocation)
                ? [
                    'latitude' => (float) $latestLocation->latitude,
                    'longitude' => (float) $latestLocation->longitude,
                    'recorded_at' => $latestLocation->recorded_at?->toIso8601String(),
                ]
                : null,
            'company' => [
                'name' => $company?->name,
                'contact_phone' => $settings->contact_phone,
                'contact_url' => $settings->contact_url,
            ],
            'driver_display_name' => $settings->show_driver_name ? $route->driver?->name : null,
            'last_updated_at' => ($latestLocation?->received_at ?? $stop->updated_at)?->toIso8601String(),
            'expires_at' => $link?->expires_at?->toIso8601String(),
            'poll_after_seconds' => $this->pollAfterSeconds($stop, $stopsRemaining),
        ];
    }

    public function maySeeLocation(Stop $stop, ?Location $location): bool
    {
        return $location !== null
            && $stop->status === StopStatus::EN_ROUTE
            && $stop->route->status->value === 'active'
            && $location->company_id === $stop->company_id
            && $location->isFresh(120);
    }

    protected function customerStatus(Stop $stop): string
    {
        if ($stop->status === StopStatus::CANCELLED || $stop->route->status->value === 'cancelled') {
            return 'cancelled';
        }

        if ($stop->isFinal()) {
            return $stop->status->value;
        }

        if ($stop->status === StopStatus::EN_ROUTE) {
            return 'en_route';
        }

        if ($stop->status === StopStatus::ARRIVED || $stop->status === StopStatus::IN_SERVICE) {
            return 'arrived';
        }

        return $stop->route->status->value === 'active' ? 'waiting' : 'scheduled';
    }

    protected function effectiveLevel(Stop $stop, CompanySetting $settings): int
    {
        $mode = $stop->effectiveVisibility($settings);

        if ($mode === VisibilityMode::LIVE && ! $settings->live_location_enabled) {
            $mode = VisibilityMode::ETA;
        }

        return $this->level($mode);
    }

    protected function level(VisibilityMode $mode): int
    {
        return match ($mode) {
            VisibilityMode::PRIVATE => 0,
            VisibilityMode::QUEUE => 1,
            VisibilityMode::ETA => 2,
            VisibilityMode::LIVE => 3,
        };
    }

    /**
     * @return array{earliest: string, latest: string}|null
     */
    protected function estimatedArrival(Stop $stop, CompanySetting $settings): ?array
    {
        if ($stop->isFinal()) {
            return null;
        }

        if ($stop->window_start_at !== null && $stop->window_end_at !== null) {
            return [
                'earliest' => $stop->window_start_at->toIso8601String(),
                'latest' => $stop->window_end_at->toIso8601String(),
            ];
        }

        $earliest = CarbonImmutable::now();
        $priorMinutes = 0;

        foreach ($stop->route->stops as $candidate) {
            if ($candidate->position >= $stop->position || $candidate->isFinal()) {
                continue;
            }
            $priorMinutes += (int) $candidate->service_duration_minutes + (int) $candidate->buffer_minutes;
        }

        if ($stop->status !== StopStatus::EN_ROUTE) {
            $priorMinutes += (int) $settings->default_travel_buffer_minutes;
        }

        $earliest = $earliest->addMinutes($priorMinutes);
        $latest = $earliest->addMinutes(max(15, (int) ($priorMinutes * 0.5)));

        return [
            'earliest' => $earliest->toIso8601String(),
            'latest' => $latest->toIso8601String(),
        ];
    }

    protected function pollAfterSeconds(Stop $stop, int $stopsRemaining): int
    {
        if ($stop->isFinal()) {
            return 0;
        }

        if ($stop->status === StopStatus::EN_ROUTE) {
            return 10;
        }

        if ($stopsRemaining === 0) {
            return 15;
        }

        if ($stopsRemaining <= 2) {
            return 30;
        }

        if ($stopsRemaining <= 5) {
            return 60;
        }

        return 120;
    }
}
