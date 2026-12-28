<?php

namespace App\Services;

use App\Models\Stop;
use App\Models\TrackingLink;
use App\Support\CompanyScope;
use Carbon\CarbonImmutable;

class TrackingTokenService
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

    /**
     * @return array{link: TrackingLink, raw: string}
     */
    public function createForStop(Stop $stop): array
    {
        $raw = $this->generateRawToken();
        $expiresAt = $this->defaultExpiry($stop);

        $link = TrackingLink::updateOrCreate(
            ['stop_id' => $stop->id],
            [
                'company_id' => $stop->company_id,
                'token_hash' => $this->hash($raw),
                'expires_at' => $expiresAt,
                'revoked_at' => null,
            ]
        );

        $this->audit->log('tracking.created', $link, null, $stop->company_id);

        return ['link' => $link, 'raw' => $raw];
    }

    /**
     * @return array{link: TrackingLink, raw: string}
     */
    public function rotate(TrackingLink $link): array
    {
        $raw = $this->generateRawToken();
        $link->forceFill([
            'token_hash' => $this->hash($raw),
            'revoked_at' => null,
            'expires_at' => $this->defaultExpiry($link->stop),
        ])->save();

        $this->audit->log('tracking.rotated', $link, null, $link->company_id);

        return ['link' => $link, 'raw' => $raw];
    }

    public function revoke(TrackingLink $link): void
    {
        $link->forceFill(['revoked_at' => now()])->save();
        $this->audit->log('tracking.revoked', $link, null, $link->company_id);
    }

    public function resolve(string $rawToken): ?TrackingLink
    {
        $link = TrackingLink::withoutGlobalScope(CompanyScope::class)
            ->where('token_hash', $this->hash($rawToken))
            ->first();

        if ($link === null || ! $link->isUsable()) {
            return null;
        }

        $link->forceFill([
            'last_accessed_at' => now(),
            'access_count' => $link->access_count + 1,
        ])->saveQuietly();

        return $link;
    }

    protected function defaultExpiry(Stop $stop): ?CarbonImmutable
    {
        $settings = $stop->route?->company?->settings;
        $ttlHours = $settings?->tracking_link_ttl_hours;

        if ($ttlHours !== null) {
            return now()->addHours((int) $ttlHours);
        }

        $route = $stop->route;
        if ($route === null) {
            return null;
        }

        $timezone = $route->company?->timezone ?? config('app.timezone', 'UTC');

        return CarbonImmutable::parse($route->service_date->toDateString(), $timezone)->endOfDay();
    }
}
