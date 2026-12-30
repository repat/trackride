<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class UserPolicy
{
    use HandlesAuthorization;

    protected function companyAdmin(User $user): bool
    {
        return $user->isTenantUser() && $user->isCompanyAdmin();
    }

    protected function sameCompany(User $user, User $model): bool
    {
        return (int) $user->company_id === (int) $model->company_id;
    }

    public function viewAny(User $user): bool
    {
        return $this->companyAdmin($user);
    }

    public function view(User $user, User $model): bool
    {
        return $this->companyAdmin($user) && $this->sameCompany($user, $model);
    }

    public function create(User $user): bool
    {
        return $this->companyAdmin($user);
    }

    public function update(User $user, User $model): bool
    {
        return $this->companyAdmin($user) && $this->sameCompany($user, $model);
    }

    public function delete(User $user, User $model): bool
    {
        return $this->companyAdmin($user) && $this->sameCompany($user, $model);
    }
}
