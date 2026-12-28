<?php

namespace App\Policies;

use App\Models\CompanySetting;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class CompanySettingPolicy
{
    use HandlesAuthorization;

    public function view(User $user, CompanySetting $settings): bool
    {
        return $user->isTenantUser() && (int) $user->company_id === (int) $settings->company_id;
    }

    public function update(User $user, CompanySetting $settings): bool
    {
        return $user->isTenantUser()
            && $user->isCompanyAdmin()
            && (int) $user->company_id === (int) $settings->company_id;
    }
}
