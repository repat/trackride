<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): View
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()
            ->where('company_id', request()->user()->company_id)
            ->orderBy('name')
            ->paginate(25);

        return view('admin.users.index', compact('users'));
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('admin.users.create');
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $user = User::create($request->validated() + [
            'company_id' => $request->user()->company_id,
            'status' => $request->validated()['status'] ?? 'active',
        ]);

        $this->audit->log('user.created', $user, ['role' => $user->role->value], $user->company_id);

        return redirect()->route('users.index')->with('status', __('ui.flash.user_created'));
    }

    public function edit(User $user): View
    {
        $target = $this->resolveTarget($user);
        $this->authorize('update', $target);

        return view('admin.users.edit', ['user' => $target]);
    }

    public function update(StoreUserRequest $request, User $user): RedirectResponse
    {
        $target = $this->resolveTarget($user);
        $this->authorize('update', $target);

        $data = $request->validated();
        $this->guardAgainstLockout($request, $target, $data);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $target->update($data);
        $this->audit->log('user.updated', $target, [
            'role' => $target->role->value,
            'status' => $target->status,
        ], $target->company_id);

        return redirect()->route('users.index')->with('status', __('ui.flash.user_updated'));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $target = $this->resolveTarget($user);
        $this->authorize('delete', $target);

        if ((int) $target->id === (int) $request->user()->id) {
            throw ValidationException::withMessages(['user' => 'You cannot delete your own account.']);
        }

        $this->guardAgainstLastAdminRemoval($target);

        $target->delete();
        $this->audit->log('user.deleted', $target, null, $target->company_id);

        return redirect()->route('users.index')->with('status', __('ui.flash.user_deleted'));
    }

    protected function resolveTarget(User $user): User
    {
        abort_unless((int) $user->company_id === (int) request()->user()->company_id, 404);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function guardAgainstLockout(Request $request, User $target, array $data): void
    {
        $targetRole = $data['role'] ?? $target->role->value;
        $targetStatus = $data['status'] ?? $target->status;
        $losesAdminAccess = $target->isCompanyAdmin()
            && ($targetRole !== 'admin' || $targetStatus !== 'active');

        if (! $losesAdminAccess) {
            return;
        }

        if ((int) $target->id === (int) $request->user()->id) {
            throw ValidationException::withMessages([
                'user' => 'You cannot demote or suspend your own account.',
            ]);
        }

        $this->guardAgainstLastAdminRemoval($target);
    }

    protected function guardAgainstLastAdminRemoval(User $target): void
    {
        if (! $target->isCompanyAdmin() || ! $target->isActive()) {
            return;
        }

        $otherActiveAdmins = User::query()
            ->where('company_id', $target->company_id)
            ->where('role', 'admin')
            ->where('status', 'active')
            ->whereKeyNot($target->id)
            ->exists();

        if (! $otherActiveAdmins) {
            throw ValidationException::withMessages([
                'user' => 'The company needs at least one active administrator.',
            ]);
        }
    }
}
