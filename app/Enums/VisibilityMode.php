<?php

namespace App\Enums;

enum VisibilityMode: string
{
    case Private = 'private';
    case Queue = 'queue';
    case Eta = 'eta';
    case Live = 'live';

    public function label(): string
    {
        return match ($this) {
            self::Private => __('ui.visibility.private'),
            self::Queue => __('ui.visibility.queue'),
            self::Eta => __('ui.visibility.eta'),
            self::Live => __('ui.visibility.live'),
        };
    }
}
