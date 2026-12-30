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
            self::Pending => __('ui.statuses.pending'),
            self::EnRoute => __('ui.statuses.en_route'),
            self::Arrived => __('ui.statuses.arrived'),
            self::InService => __('ui.statuses.in_service'),
            self::Completed => __('ui.statuses.completed'),
            self::Skipped => __('ui.statuses.skipped'),
            self::Cancelled => __('ui.statuses.cancelled'),
        };
    }
}
