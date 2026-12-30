<?php

namespace App\Enums;

enum RouteStatus: string
{
    case DRAFT = 'draft';
    case SCHEDULED = 'scheduled';
    case ACTIVE = 'active';
    case COMPLETED = 'completed';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => __('ui.route_statuses.draft'),
            self::SCHEDULED => __('ui.route_statuses.scheduled'),
            self::ACTIVE => __('ui.route_statuses.active'),
            self::COMPLETED => __('ui.route_statuses.completed'),
            self::CANCELLED => __('ui.route_statuses.cancelled'),
        };
    }
}
