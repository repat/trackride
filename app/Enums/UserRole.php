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
            self::PlatformAdmin => __('ui.roles.platform_admin'),
            self::Admin => __('ui.roles.admin'),
            self::Dispatcher => __('ui.roles.dispatcher'),
        };
    }
}
