<?php

namespace App\Enums;

enum UserRole: string
{
    case PlatformAdmin = 'platform_admin';
    case Admin = 'admin';
    case Dispatcher = 'dispatcher';

    public function label(): string
    {
        return match ($this) {
            self::PlatformAdmin => 'Platform Admin',
            self::Admin => 'Admin',
            self::Dispatcher => 'Dispatcher',
        };
    }
}
