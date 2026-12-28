<?php

namespace App\Models\Traits\Methods;

use App\Models\User;

trait CompanyMethods
{
    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    public function isPlatformAdminUser(User $user): bool
    {
        return $user->isPlatformAdmin();
    }
}
