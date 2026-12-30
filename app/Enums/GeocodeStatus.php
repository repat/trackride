<?php

namespace App\Enums;

enum GeocodeStatus: string
{
    case NotGeocoded = 'not_geocoded';
    case Geocoded = 'geocoded';
    case Pinned = 'pinned';
    case Manual = 'manual';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::NotGeocoded => __('ui.geocode_statuses.not_geocoded'),
            self::Geocoded => __('ui.geocode_statuses.geocoded'),
            self::Pinned => __('ui.geocode_statuses.pinned'),
            self::Manual => __('ui.geocode_statuses.manual'),
            self::Failed => __('ui.geocode_statuses.failed'),
        };
    }
}
