<?php

namespace App\Enums;

enum VisibilityMode: string
{
    case PRIVATE = 'private';
    case QUEUE = 'queue';
    case ETA = 'eta';
    case LIVE = 'live';

    public function label(): string
    {
        return match ($this) {
            self::PRIVATE => __('ui.visibility.private'),
            self::QUEUE => __('ui.visibility.queue'),
            self::ETA => __('ui.visibility.eta'),
            self::LIVE => __('ui.visibility.live'),
        };
    }
}
