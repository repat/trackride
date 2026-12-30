<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;

class CompanyController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function suspend(Company $company): RedirectResponse
    {
        $company->update(['status' => 'suspended']);
        $this->audit->log('platform.company.suspended', $company, ['actor_role' => 'platform_admin'], $company->id);

        return back()->with('status', __('ui.flash.company_suspended'));
    }

    public function reactivate(Company $company): RedirectResponse
    {
        $company->update(['status' => 'active']);
        $this->audit->log('platform.company.reactivated', $company, ['actor_role' => 'platform_admin'], $company->id);

        return back()->with('status', __('ui.flash.company_reactivated'));
    }
}
