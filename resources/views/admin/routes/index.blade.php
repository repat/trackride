@extends('layouts.app')

@section('content')
<h1>Routes</h1>
<div class="card">
<form method="GET" action="{{ route('routes.index') }}" class="form-grid">
    <label>Date <input type="date" name="date" value="{{ request('date') }}"></label>
    <label>Driver
        <select name="driver_id">
            <option value="">All</option>
            @foreach ($drivers as $driver)
                <option value="{{ $driver->id }}" @selected((string) request('driver_id') === (string) $driver->id)>{{ $driver->name }}</option>
            @endforeach
        </select>
    </label>
    <label>Status
        <select name="status">
            <option value="">All</option>
            @foreach (['draft', 'scheduled', 'active', 'completed', 'cancelled'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ \App\Enums\RouteStatus::from($status)->label() }}</option>
            @endforeach
        </select>
    </label>
    <div><button type="submit">Filter</button> <a class="btn secondary" href="{{ route('routes.create') }}">New route</a></div>
</form>
</div>
<div class="card">
<table>
    <thead><tr><th>Date</th><th>Title</th><th>Driver</th><th>Status</th><th>Stops</th></tr></thead>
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
        <tr><td colspan="5">No routes found.</td></tr>
    @endforelse
    </tbody>
</table>
{{ $routes->links() }}
</div>
@endsection
