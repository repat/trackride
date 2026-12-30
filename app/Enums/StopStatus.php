<?php

namespace App\Enums;

enum StopStatus: string
{
    case PENDING = 'pending';
    case EN_ROUTE = 'en_route';
    case ARRIVED = 'arrived';
    case IN_SERVICE = 'in_service';
    case COMPLETED = 'completed';
    case SKIPPED = 'skipped';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => __('ui.statuses.pending'),
            self::EN_ROUTE => __('ui.statuses.en_route'),
            self::ARRIVED => __('ui.statuses.arrived'),
            self::IN_SERVICE => __('ui.statuses.in_service'),
            self::COMPLETED => __('ui.statuses.completed'),
            self::SKIPPED => __('ui.statuses.skipped'),
            self::CANCELLED => __('ui.statuses.cancelled'),
        };
    }
}
