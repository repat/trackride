@extends('layouts.app')

@section('content')
<h1>{{ __('ui.nav.users') }}</h1>
<div class="actions"><a class="btn" href="{{ route('users.create') }}">{{ __('ui.users.new_user') }}</a></div>
<div class="card">
<table>
    <thead><tr><th>{{ __('ui.common.name') }}</th><th>{{ __('ui.auth.email') }}</th><th>{{ __('ui.users.role') }}</th><th>{{ __('ui.dashboard.status') }}</th><th>{{ __('ui.users.last_login') }}</th><th></th></tr></thead>
    <tbody>
    @forelse ($users as $user)
        <tr>
            <td>{{ $user->name }}@if ($user->id === auth()->id()) <span class="muted">{{ __('ui.common.you') }}</span> @endif</td>
            <td>{{ $user->email }}</td>
            <td><span class="badge">{{ $user->role->label() }}</span></td>
            <td>{{ __('ui.plain_status.'.$user->status) }}</td>
            <td>{{ $user->last_login_at?->diffForHumans() ?? '—' }}</td>
            <td>
                <a href="{{ route('users.edit', $user) }}">{{ __('ui.common.edit') }}</a>
                @if ($user->id !== auth()->id())
                    <form method="POST" action="{{ route('users.destroy', $user) }}" style="display:inline" onsubmit="return confirm('Delete this user?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="danger small">{{ __('ui.common.delete') }}</button>
                    </form>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="6">{{ __('ui.users.no_users') }}</td></tr>
    @endforelse
    </tbody>
</table>
{{ $users->links() }}
</div>
@endsection
