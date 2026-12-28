<?php

namespace App\Enums;

enum StopStatus: string
{
    case Pending = 'pending';
    case EnRoute = 'en_route';
    case Arrived = 'arrived';
    case InService = 'in_service';
    case Completed = 'completed';
    case Skipped = 'skipped';
    case Cancelled = 'cancelled';
}
