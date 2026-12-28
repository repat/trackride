<?php

namespace App\Enums;

enum GeocodeStatus: string
{
    case NotGeocoded = 'not_geocoded';
    case Geocoded = 'geocoded';
    case Pinned = 'pinned';
    case Manual = 'manual';
    case Failed = 'failed';
}
