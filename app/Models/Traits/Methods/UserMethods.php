<?php

namespace App\Models\Traits\Methods;

use App\Enums\UserRole;

trait UserMethods
{
    public function isPlatformAdmin(): bool
    {
        return $this->role === UserRole::PlatformAdmin;
    }

    public function isTenantUser(): bool
    {
        return $this->role !== UserRole::PlatformAdmin && $this->company_id !== null;
    }

    public function isCompanyAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
