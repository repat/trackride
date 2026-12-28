<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\Route;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $todayRoutes = Route::query()
            ->whereDate('service_date', now()->toDateString())
            ->with(['driver', 'stops'])
            ->orderBy('scheduled_start_at')
            ->get();

        $drivers = Driver::query()
            ->with(['location', 'devices'])
            ->orderBy('name')
            ->get();

        return view('admin.dashboard', compact('todayRoutes', 'drivers'));
    }
}
