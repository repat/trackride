<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDriverRequest;
use App\Models\Driver;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DriverController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): View
    {
        $this->authorize('viewAny', Driver::class);
        $drivers = Driver::query()->with(['devices', 'location'])->orderBy('name')->paginate(25);

        return view('admin.drivers.index', compact('drivers'));
    }

    public function create(): View
    {
        $this->authorize('create', Driver::class);
        $users = $this->linkableUsers();

        return view('admin.drivers.create', compact('users'));
    }

    public function store(StoreDriverRequest $request): RedirectResponse
    {
        $this->authorize('create', Driver::class);
        $data = $request->validated();
        $data['company_id'] = $request->user()->company_id;
        $data['user_id'] = $this->validatedLinkableUserId($request, $data['user_id'] ?? null);

        $driver = Driver::create($data);
        $this->audit->log('driver.created', $driver, null, $driver->company_id);

        return redirect()->route('drivers.show', $driver)->with('status', __('ui.flash.driver_created'));
    }

    public function show(Driver $driver): View
    {
        $this->authorize('view', $driver);
        $driver->load(['devices', 'location', 'routes.stops']);

        return view('admin.drivers.show', compact('driver'));
    }

    public function edit(Driver $driver): View
    {
        $this->authorize('update', $driver);
        $users = $this->linkableUsers($driver);

        return view('admin.drivers.edit', compact('driver', 'users'));
    }

    public function update(StoreDriverRequest $request, Driver $driver): RedirectResponse
    {
        $this->authorize('update', $driver);
        $data = $request->validated();
        unset($data['company_id']);
        $data['user_id'] = $this->validatedLinkableUserId($request, $data['user_id'] ?? null, $driver);

        $driver->update($data);
        $this->audit->log('driver.updated', $driver, null, $driver->company_id);

        return redirect()->route('drivers.show', $driver)->with('status', __('ui.flash.driver_updated'));
    }

    public function destroy(Driver $driver): RedirectResponse
    {
        $this->authorize('delete', $driver);
        $driver->delete();
        $this->audit->log('driver.deleted', $driver, null, $driver->company_id);

        return redirect()->route('drivers.index')->with('status', __('ui.flash.driver_deleted'));
    }

    protected function linkableUsers(?Driver $excludeDriver = null)
    {
        return User::query()
            ->where('company_id', request()->user()->company_id)
            ->whereDoesntHave('driver', fn ($query) => $excludeDriver ? $query->whereKeyNot($excludeDriver->id) : $query)
            ->orderBy('name')
            ->get();
    }

    protected function validatedLinkableUserId(Request $request, mixed $userId, ?Driver $driver = null): ?int
    {
        if ($userId === null || $userId === '') {
            return null;
        }

        $exists = User::query()
            ->whereKey($userId)
            ->where('company_id', $request->user()->company_id)
            ->when($driver, fn ($query) => $query->whereDoesntHave('driver', fn ($q) => $q->whereKeyNot($driver->id)))
            ->exists();

        abort_unless($exists, 422, 'Linked user must belong to your company and not already be linked to another driver.');

        return (int) $userId;
    }
}
