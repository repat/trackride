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
            self::Private => 'Private',
            self::Queue => 'Queue',
            self::Eta => 'ETA',
            self::Live => 'Live',
        };
    }
}
