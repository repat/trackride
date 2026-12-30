@extends('layouts.app')

@section('content')
<h1>{{ __('ui.platform.companies') }}</h1>
<div class="card">
<table>
    <thead><tr><th>{{ __('ui.common.name') }}</th><th>{{ __('ui.dashboard.status') }}</th><th>{{ __('ui.nav.users') }}</th><th>{{ __('ui.nav.drivers') }}</th><th>{{ __('ui.nav.routes') }}</th><th>{{ __('ui.platform.created') }}</th><th></th></tr></thead>
    <tbody>
    @forelse ($companies as $company)
        <tr>
            <td>{{ $company->name }}<div class="muted">{{ $company->slug }} · {{ $company->timezone }}</div></td>
            <td><span class="badge">{{ __('ui.plain_status.'.$company->status) }}</span></td>
            <td>{{ $company->users_count }}</td>
            <td>{{ $company->drivers_count }}</td>
            <td>{{ $company->routes_count }}</td>
            <td>{{ $company->created_at?->toDateString() }}</td>
            <td>
                @if ($company->status === 'active')
                    <form method="POST" action="{{ route('platform.companies.suspend', $company) }}" onsubmit="return confirm('Suspend this company? Its users and devices will be blocked.')">@csrf<button class="danger small" type="submit">{{ __('ui.platform.suspend') }}</button></form>
                @else
                    <form method="POST" action="{{ route('platform.companies.reactivate', $company) }}">@csrf<button class="small" type="submit">{{ __('ui.platform.reactivate') }}</button></form>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="7">{{ __('ui.platform.no_companies') }}</td></tr>
    @endforelse
    </tbody>
</table>
{{ $companies->links() }}
</div>
@endsection
