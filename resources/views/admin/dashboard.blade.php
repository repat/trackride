@extends('layouts.app')

@section('content')
<h1>{{ __('ui.dashboard.today') }} {{ now()->toDateString() }}</h1>

<div class="grid">
    @forelse ($todayRoutes as $route)
        <div class="card">
            <strong><a href="{{ route('routes.show', $route) }}">{{ $route->title ?: 'Route #'.$route->id }}</a></strong>
            <div class="muted">{{ $route->driver?->name }} · {{ $route->stops->count() }} stops · <span class="badge">{{ $route->status->label() }}</span></div>
            <ul>
                @foreach ($route->stops as $stop)
                    <li>{{ __('ui.stops.stop_label') }} {{ $stop->position }}: {{ $stop->customer_name }} — {{ $stop->status->label() }}</li>
                @endforeach
            </ul>
        </div>
    @empty
        <div class="card">{{ __('ui.dashboard.no_routes') }} <a href="{{ route('routes.create') }}">{{ __('ui.dashboard.create_one') }}</a>.</div>
    @endforelse
</div>

<div class="card">
    <h2>{{ __('ui.nav.drivers') }}</h2>
    <table>
        <thead><tr><th>{{ __('ui.dashboard.driver') }}</th><th>{{ __('ui.dashboard.status') }}</th><th>{{ __('ui.dashboard.last_location') }}</th><th>{{ __('ui.dashboard.device_seen') }}</th></tr></thead>
        <tbody>
        @forelse ($drivers as $driver)
            <tr>
                <td><a href="{{ route('drivers.show', $driver) }}">{{ $driver->name }}</a></td>
                <td>{{ __('ui.plain_status.'.$driver->status) }}</td>
                <td>
                    @if ($driver->location)
                        {{ $driver->location->received_at?->diffForHumans() }}
                        @unless ($driver->location->isFresh())
                            <span class="error">{{ __('ui.dashboard.stale') }}</span>
                        @endunless
                    @else
                        —
                    @endif
                </td>
                <td>{{ $driver->devices->whereNull('revoked_at')->first()?->last_seen_at?->diffForHumans() ?? '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="4">{{ __('ui.dashboard.no_drivers') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
