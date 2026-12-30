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

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::EnRoute => 'En Route',
            self::Arrived => 'Arrived',
            self::InService => 'In Service',
            self::Completed => 'Completed',
            self::Skipped => 'Skipped',
            self::Cancelled => 'Cancelled',
        };
    }
}
