@extends('layouts.app')

@section('content')
<h1>Platform — companies</h1>
<div class="card">
<table>
    <thead><tr><th>Name</th><th>Status</th><th>Users</th><th>Drivers</th><th>Routes</th><th>Created</th><th></th></tr></thead>
    <tbody>
    @forelse ($companies as $company)
        <tr>
            <td>{{ $company->name }}<div class="muted">{{ $company->slug }} · {{ $company->timezone }}</div></td>
            <td><span class="badge">{{ $company->status }}</span></td>
            <td>{{ $company->users_count }}</td>
            <td>{{ $company->drivers_count }}</td>
            <td>{{ $company->routes_count }}</td>
            <td>{{ $company->created_at?->toDateString() }}</td>
            <td>
                @if ($company->status === 'active')
                    <form method="POST" action="{{ route('platform.companies.suspend', $company) }}" onsubmit="return confirm('Suspend this company? Its users and devices will be blocked.')">@csrf<button class="danger small" type="submit">Suspend</button></form>
                @else
                    <form method="POST" action="{{ route('platform.companies.reactivate', $company) }}">@csrf<button class="small" type="submit">Reactivate</button></form>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="7">No companies yet.</td></tr>
    @endforelse
    </tbody>
</table>
{{ $companies->links() }}
</div>
@endsection
