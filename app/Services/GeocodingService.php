<?php

namespace App\Services;

use App\Enums\GeocodeStatus;
use App\Models\GeocodeCache;
use App\Models\Stop;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GeocodingService
{
    public function addressForStop(Stop $stop): string
    {
        return trim(implode(', ', array_filter([
            $stop->address_line,
            $stop->postal_code.' '.$stop->city,
            $stop->country_code,
        ])));
    }

    public function addressHash(Stop $stop): string
    {
        $normalized = Str::lower(preg_replace('/\s+/', ' ', $this->addressForStop($stop)) ?? '');

        return hash('sha256', $normalized);
    }

    /**
     * Look up coordinates for a stop. Non-blocking: failures mark the stop
     * `failed` and never throw to the caller.
     */
    public function geocodeStop(Stop $stop): Stop
    {
        $settings = $stop->route?->company?->settings;

        if ($settings === null || ! $settings->geocoding_enabled) {
            return $stop;
        }

        $hash = $this->addressHash($stop);

        $cached = GeocodeCache::query()
            ->where('company_id', $stop->company_id)
            ->where('address_hash', $hash)
            ->first();

        if ($cached !== null) {
            $stop->forceFill([
                'latitude' => $cached->latitude,
                'longitude' => $cached->longitude,
                'geocode_status' => GeocodeStatus::GEOCODED,
                'geocoded_at' => now(),
            ])->save();

            return $stop;
        }

        try {
            $query = [
                'q' => $this->addressForStop($stop),
                'format' => 'jsonv2',
                'limit' => 1,
                'countrycodes' => Str::lower($stop->country_code),
                'accept-language' => $stop->route?->company?->locale ?? 'de',
            ];

            if (! empty(config('trackride.geocoder_api_key'))) {
                $query['api_key'] = config('trackride.geocoder_api_key');
            }

            $response = Http::withHeaders([
                'User-Agent' => config('trackride.geocoder_user_agent', 'TrackRide/0.1'),
                'Accept' => 'application/json',
            ])->timeout(3)->get(config('trackride.geocoder_url'), $query);

            if (! $response->successful()) {
                throw new \RuntimeException('Geocoder returned HTTP '.$response->status());
            }

            $results = $response->json();
            if (! is_array($results) || $results === [] || ! isset($results[0]['lat'], $results[0]['lon'])) {
                throw new \RuntimeException('Geocoder returned no match.');
            }

            $latitude = (float) $results[0]['lat'];
            $longitude = (float) $results[0]['lon'];
            $displayName = $results[0]['display_name'] ?? null;

            GeocodeCache::query()->updateOrCreate(
                ['company_id' => $stop->company_id, 'address_hash' => $hash],
                [
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'provider' => 'nominatim',
                    'display_name' => $displayName,
                    'fetched_at' => now(),
                ]
            );

            $stop->forceFill([
                'latitude' => $latitude,
                'longitude' => $longitude,
                'geocode_status' => GeocodeStatus::GEOCODED,
                'geocoded_at' => now(),
            ])->save();
        } catch (\Throwable) {
            $stop->forceFill(['geocode_status' => GeocodeStatus::FAILED])->save();
        }

        return $stop;
    }
}
