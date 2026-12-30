<?php

namespace App\Enums;

enum UserRole: string
{
    case PLATFORM_ADMIN = 'platform_admin';
    case ADMIN = 'admin';
    case DISPATCHER = 'dispatcher';

    public function label(): string
    {
        return match ($this) {
            self::PLATFORM_ADMIN => __('ui.roles.platform_admin'),
            self::ADMIN => __('ui.roles.admin'),
            self::DISPATCHER => __('ui.roles.dispatcher'),
        };
    }
}
