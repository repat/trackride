@extends('layouts.app')

@section('content')
<div class="dashboard-hero">
    <div>
        <div class="hero-date">{{ $todayLabel }}</div>
        <div class="hero-summary">
            {{ __('ui.dashboard.routes_today', ['count' => $todayRoutes->count()]) }}
            ·
            {{ __('ui.dashboard.stops_today', ['count' => $todayStopsCount]) }}
        </div>
    </div>
    <a class="btn hero-action" href="{{ route('routes.create') }}">{{ __('ui.routes.new_route') }}</a>
</div>

<div class="card">
    <h2>{{ __('ui.dashboard.routes_heading') }}</h2>
    <table>
        <thead>
            <tr>
                <th>{{ __('ui.dashboard.route') }}</th>
                <th>{{ __('ui.dashboard.driver') }}</th>
                <th>{{ __('ui.dashboard.status') }}</th>
                <th>{{ __('ui.dashboard.stops') }}</th>
                <th>{{ __('ui.dashboard.progress') }}</th>
            </tr>
        </thead>
        <tbody>
        @forelse ($todayRoutes as $route)
            @php($completedCount = $route->stops->filter(fn ($stop) => $stop->status === \App\Enums\StopStatus::COMPLETED)->count())
            @php($totalStops = $route->stops->count())
            <tr>
                <td><a href="{{ route('routes.show', $route) }}">{{ $route->title ?: 'Route #'.$route->id }}</a></td>
                <td>{{ $route->driver?->name }}</td>
                <td><span class="badge">{{ $route->status->label() }}</span></td>
                <td>{{ $totalStops }}</td>
                <td>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: {{ $totalStops > 0 ? (int) round($completedCount / $totalStops * 100) : 0 }}%"></div>
                    </div>
                    <span class="muted">{{ $completedCount }} / {{ $totalStops }}</span>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">
                    {{ __('ui.dashboard.no_routes') }}
                    <a href="{{ route('routes.create') }}">{{ __('ui.dashboard.create_one') }}</a>.
                </td>
            </tr>
        @endforelse
        </tbody>
    </table>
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
