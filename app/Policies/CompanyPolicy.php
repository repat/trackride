<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class CompanyPolicy
{
    use HandlesAuthorization;

    public function view(User $user, Company $company): bool
    {
        return $user->isTenantUser() && (int) $user->company_id === (int) $company->id;
    }

    public function update(User $user, Company $company): bool
    {
        return $user->isTenantUser()
            && $user->isCompanyAdmin()
            && (int) $user->company_id === (int) $company->id;
    }
}
