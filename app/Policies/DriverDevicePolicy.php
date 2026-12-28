<?php

namespace App\Policies;

use App\Models\Driver;
use App\Models\DriverDevice;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class DriverDevicePolicy
{
    use HandlesAuthorization;

    public function pair(User $user, Driver $driver): bool
    {
        return $user->isTenantUser()
            && $user->isCompanyAdmin()
            && (int) $user->company_id === (int) $driver->company_id;
    }

    public function revoke(User $user, DriverDevice $device): bool
    {
        return $user->isTenantUser()
            && $user->isCompanyAdmin()
            && (int) $user->company_id === (int) $device->company_id;
    }
}
