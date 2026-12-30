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
            self::NotGeocoded => 'Not geocoded',
            self::Geocoded => 'Geocoded',
            self::Pinned => 'Pinned',
            self::Manual => 'Manual',
            self::Failed => 'Failed',
        };
    }
}
