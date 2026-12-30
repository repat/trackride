@extends('layouts.app')

@section('content')
<h1>Today {{ now()->toDateString() }}</h1>

<div class="grid">
    @forelse ($todayRoutes as $route)
        <div class="card">
            <strong><a href="{{ route('routes.show', $route) }}">{{ $route->title ?: 'Route #'.$route->id }}</a></strong>
            <div class="muted">{{ $route->driver?->name }} · {{ $route->stops->count() }} stops · <span class="badge">{{ $route->status->label() }}</span></div>
            <ul>
                @foreach ($route->stops as $stop)
                    <li>Stop {{ $stop->position }}: {{ $stop->customer_name }} — {{ $stop->status->label() }}</li>
                @endforeach
            </ul>
        </div>
    @empty
        <div class="card">No routes for today yet. <a href="{{ route('routes.create') }}">Create one</a>.</div>
    @endforelse
</div>

<div class="card">
    <h2>Drivers</h2>
    <table>
        <thead><tr><th>Driver</th><th>Status</th><th>Last location</th><th>Device seen</th></tr></thead>
        <tbody>
        @forelse ($drivers as $driver)
            <tr>
                <td><a href="{{ route('drivers.show', $driver) }}">{{ $driver->name }}</a></td>
                <td>{{ $driver->status }}</td>
                <td>
                    @if ($driver->location)
                        {{ $driver->location->received_at?->diffForHumans() }}
                        @unless ($driver->location->isFresh())
                            <span class="error">(stale)</span>
                        @endunless
                    @else
                        —
                    @endif
                </td>
                <td>{{ $driver->devices->whereNull('revoked_at')->first()?->last_seen_at?->diffForHumans() ?? '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="4">No drivers yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
