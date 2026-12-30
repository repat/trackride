<?php

namespace App\Enums;

enum RouteStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Active = 'active';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => __('ui.route_statuses.draft'),
            self::Scheduled => __('ui.route_statuses.scheduled'),
            self::Active => __('ui.route_statuses.active'),
            self::Completed => __('ui.route_statuses.completed'),
            self::Cancelled => __('ui.route_statuses.cancelled'),
        };
    }
}
