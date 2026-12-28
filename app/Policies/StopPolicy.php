<?php

namespace App\Policies;

use App\Models\Stop;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class StopPolicy
{
    use HandlesAuthorization;

    protected function tenant(User $user, ?Stop $stop = null): bool
    {
        return $user->isTenantUser() && ($stop === null || (int) $user->company_id === (int) $stop->company_id);
    }

    public function viewAny(User $user): bool
    {
        return $this->tenant($user);
    }

    public function view(User $user, Stop $stop): bool
    {
        return $this->tenant($user, $stop);
    }

    public function create(User $user): bool
    {
        return $this->tenant($user);
    }

    public function update(User $user, Stop $stop): bool
    {
        return $this->tenant($user, $stop);
    }

    public function delete(User $user, Stop $stop): bool
    {
        return $this->tenant($user, $stop);
    }
}
