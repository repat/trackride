<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $companies = Company::query()
            ->withCount(['users', 'drivers', 'routes'])
            ->orderBy('name')
            ->paginate(50);

        return view('platform.dashboard', compact('companies'));
    }
}
