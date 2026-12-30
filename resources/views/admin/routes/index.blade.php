@extends('layouts.app')

@section('content')
<h1>{{ __('ui.nav.routes') }}</h1>
<div class="card">
<form method="GET" action="{{ route('routes.index') }}" class="form-grid">
    <label>{{ __('ui.common.date') }} <input type="date" name="date" value="{{ request('date') }}"></label>
    <label>{{ __('ui.dashboard.driver') }}
        <select name="driver_id">
            <option value="">{{ __('ui.common.all') }}</option>
            @foreach ($drivers as $driver)
                <option value="{{ $driver->id }}" @selected((string) request('driver_id') === (string) $driver->id)>{{ $driver->name }}</option>
            @endforeach
        </select>
    </label>
    <label>{{ __('ui.dashboard.status') }}
        <select name="status">
            <option value="">{{ __('ui.common.all') }}</option>
            @foreach (['draft', 'scheduled', 'active', 'completed', 'cancelled'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ \App\Enums\RouteStatus::from($status)->label() }}</option>
            @endforeach
        </select>
    </label>
    <div><button type="submit">{{ __('ui.common.filter') }}</button> <a class="btn secondary" href="{{ route('routes.create') }}">{{ __('ui.routes.new_route') }}</a></div>
</form>
</div>
<div class="card">
<table>
    <thead><tr><th>{{ __('ui.common.date') }}</th><th>{{ __('ui.common.title') }}</th><th>{{ __('ui.dashboard.driver') }}</th><th>{{ __('ui.dashboard.status') }}</th><th>{{ __('ui.common.stops') }}</th></tr></thead>
    <tbody>
    @forelse ($routes as $route)
        <tr>
            <td>{{ $route->service_date->toDateString() }}</td>
            <td><a href="{{ route('routes.show', $route) }}">{{ $route->title ?: 'Route #'.$route->id }}</a></td>
            <td>{{ $route->driver?->name }}</td>
            <td><span class="badge">{{ $route->status->label() }}</span></td>
            <td>{{ $route->stops->count() }}</td>
        </tr>
    @empty
        <tr><td colspan="5">{{ __('ui.routes.no_routes_found') }}</td></tr>
    @endforelse
    </tbody>
</table>
{{ $routes->links() }}
</div>
@endsection
