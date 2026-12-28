<?php

namespace App\Policies;

use App\Models\Driver;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class DriverPolicy
{
    use HandlesAuthorization;

    protected function tenant(User $user, ?Driver $driver = null): bool
    {
        return $user->isTenantUser() && ($driver === null || (int) $user->company_id === (int) $driver->company_id);
    }

    public function viewAny(User $user): bool
    {
        return $this->tenant($user);
    }

    public function view(User $user, Driver $driver): bool
    {
        return $this->tenant($user, $driver);
    }

    public function create(User $user): bool
    {
        return $this->tenant($user);
    }

    public function update(User $user, Driver $driver): bool
    {
        return $this->tenant($user, $driver);
    }

    public function delete(User $user, Driver $driver): bool
    {
        return $this->tenant($user, $driver);
    }
}
