<?php

namespace App\Models\Traits\Methods;

use App\Enums\UserRole;
use App\Notifications\ResetPasswordNotification;

trait UserMethods
{
    public function isPlatformAdmin(): bool
    {
        return $this->role === UserRole::PLATFORM_ADMIN;
    }

    public function isTenantUser(): bool
    {
        return $this->role !== UserRole::PLATFORM_ADMIN && $this->company_id !== null;
    }

    public function isCompanyAdmin(): bool
    {
        return $this->role === UserRole::ADMIN;
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }
}
