<?php

namespace App\Enums;

enum GeocodeStatus: string
{
    case NOT_GEOCODED = 'not_geocoded';
    case GEOCODED = 'geocoded';
    case PINNED = 'pinned';
    case MANUAL = 'manual';
    case FAILED = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::NOT_GEOCODED => __('ui.geocode_statuses.not_geocoded'),
            self::GEOCODED => __('ui.geocode_statuses.geocoded'),
            self::PINNED => __('ui.geocode_statuses.pinned'),
            self::MANUAL => __('ui.geocode_statuses.manual'),
            self::FAILED => __('ui.geocode_statuses.failed'),
        };
    }
}
