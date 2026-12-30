<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRouteRequest;
use App\Models\Driver;
use App\Models\Route;
use App\Services\AuditLogger;
use App\Services\RouteImportService;
use App\Services\RouteProgressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RouteController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly RouteProgressService $routeProgress,
        private readonly RouteImportService $routeImport,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Route::class);

        $routes = Route::query()
            ->with(['driver', 'stops'])
            ->when($request->filled('date'), fn ($q) => $q->whereDate('service_date', $request->string('date')))
            ->when($request->filled('driver_id'), fn ($q) => $q->where('driver_id', $request->integer('driver_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderByDesc('service_date')->orderBy('scheduled_start_at')
            ->paginate(25);

        $drivers = Driver::query()->orderBy('name')->get();

        return view('admin.routes.index', compact('routes', 'drivers'));
    }

    public function create(): View
    {
        $this->authorize('create', Route::class);
        $drivers = Driver::query()->where('status', 'active')->orderBy('name')->get();

        return view('admin.routes.create', compact('drivers'));
    }

    public function store(StoreRouteRequest $request): RedirectResponse
    {
        $this->authorize('create', Route::class);
        $data = $request->validated();

        $driver = Driver::query()->whereKey($data['driver_id'])->first();
        abort_unless($driver !== null, 422, 'Driver not found in your company.');

        $route = Route::create([
            'company_id' => $driver->company_id,
            'driver_id' => $driver->id,
            'title' => $data['title'] ?? null,
            'service_date' => $data['service_date'],
            'status' => $data['status'] ?? 'draft',
            'scheduled_start_at' => $data['scheduled_start_at'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        $this->audit->log('route.created', $route, null, $route->company_id);

        return redirect()->route('routes.show', $route)->with('status', __('ui.flash.route_created'));
    }

    public function show(Route $route): View
    {
        $this->authorize('view', $route);
        $route->load(['driver', 'stops.trackingLink']);

        return view('admin.routes.show', compact('route'));
    }

    public function edit(Route $route): View
    {
        $this->authorize('update', $route);
        $drivers = Driver::query()->where('company_id', $route->company_id)->orderBy('name')->get();

        return view('admin.routes.edit', compact('route', 'drivers'));
    }

    public function update(StoreRouteRequest $request, Route $route): RedirectResponse
    {
        $this->authorize('update', $route);
        $data = $request->validated();

        $driver = Driver::query()->whereKey($data['driver_id'])->first();
        abort_unless($driver !== null, 422, 'Driver not found in your company.');

        $driverChanged = (int) $route->driver_id !== (int) $driver->id;

        $route->update([
            'driver_id' => $driver->id,
            'title' => $data['title'] ?? null,
            'service_date' => $data['service_date'],
            'scheduled_start_at' => $data['scheduled_start_at'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        if ($driverChanged) {
            $this->routeImport->revokeForRoute($route, 'driver_reassigned');
        }

        $this->audit->log('route.updated', $route, null, $route->company_id);

        return redirect()->route('routes.show', $route)->with('status', __('ui.flash.route_updated'));
    }

    public function destroy(Route $route): RedirectResponse
    {
        $this->authorize('delete', $route);
        $route->update(['status' => 'cancelled']);
        $this->routeImport->revokeForRoute($route, 'route_cancelled');
        $this->audit->log('route.cancelled', $route, null, $route->company_id);

        return redirect()->route('routes.index')->with('status', __('ui.flash.route_cancelled'));
    }

    public function start(Route $route): RedirectResponse
    {
        $this->authorize('update', $route);
        $this->routeProgress->startRoute($route);

        return back()->with('status', __('ui.flash.route_started'));
    }

    public function end(Route $route): RedirectResponse
    {
        $this->authorize('update', $route);
        $this->routeProgress->endRoute($route);

        return back()->with('status', __('ui.flash.route_completed'));
    }
}
