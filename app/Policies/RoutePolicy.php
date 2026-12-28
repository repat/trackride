<?php

namespace App\Policies;

use App\Models\Route;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class RoutePolicy
{
    use HandlesAuthorization;

    protected function tenant(User $user, ?Route $route = null): bool
    {
        return $user->isTenantUser() && ($route === null || (int) $user->company_id === (int) $route->company_id);
    }

    public function viewAny(User $user): bool
    {
        return $this->tenant($user);
    }

    public function view(User $user, Route $route): bool
    {
        return $this->tenant($user, $route);
    }

    public function create(User $user): bool
    {
        return $this->tenant($user);
    }

    public function update(User $user, Route $route): bool
    {
        return $this->tenant($user, $route);
    }

    public function delete(User $user, Route $route): bool
    {
        return $this->tenant($user, $route);
    }
}
