@extends('layouts.app')

@section('content')
<h1>Users</h1>
<div class="actions"><a class="btn" href="{{ route('users.create') }}">New user</a></div>
<div class="card">
<table>
    <thead><tr><th>Name</th><th>E-mail</th><th>Role</th><th>Status</th><th>Last login</th><th></th></tr></thead>
    <tbody>
    @forelse ($users as $user)
        <tr>
            <td>{{ $user->name }}@if ($user->id === auth()->id()) <span class="muted">(you)</span> @endif</td>
            <td>{{ $user->email }}</td>
            <td><span class="badge">{{ $user->role->label() }}</span></td>
            <td>{{ $user->status }}</td>
            <td>{{ $user->last_login_at?->diffForHumans() ?? '—' }}</td>
            <td>
                <a href="{{ route('users.edit', $user) }}">Edit</a>
                @if ($user->id !== auth()->id())
                    <form method="POST" action="{{ route('users.destroy', $user) }}" style="display:inline" onsubmit="return confirm('Delete this user?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="danger small">Delete</button>
                    </form>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="6">No users yet.</td></tr>
    @endforelse
    </tbody>
</table>
{{ $users->links() }}
</div>
@endsection
