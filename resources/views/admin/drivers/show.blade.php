@extends('layouts.app')

@section('content')
<h1>{{ $driver->name }}</h1>
<div class="card">
    <p><span class="badge">{{ __('ui.plain_status.'.$driver->status) }}</span> {{ $driver->phone ?? '' }} {{ $driver->email ?? '' }}</p>
    @if ($driver->notes)<p>{{ $driver->notes }}</p>@endif
    <div class="actions">
        <a class="btn secondary" href="{{ route('drivers.edit', $driver) }}">{{ __('ui.common.edit') }}</a>
        @can('pair', [\App\Models\DriverDevice::class, $driver])
            <form method="POST" action="{{ route('drivers.pairing.store', $driver) }}">@csrf<button type="submit">{{ __('ui.drivers.pair_phone') }}</button></form>
        @endcan
    </div>
    <h2>{{ __('ui.drivers.devices') }}</h2>
    <table>
        <thead><tr><th>{{ __('ui.drivers.label') }}</th><th>{{ __('ui.drivers.paired') }}</th><th>{{ __('ui.drivers.last_seen') }}</th><th>{{ __('ui.drivers.revoked') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($driver->devices as $device)
            <tr>
                <td>{{ $device->label ?? 'Phone' }}</td>
                <td>{{ $device->paired_at?->diffForHumans() }}</td>
                <td>{{ $device->last_seen_at?->diffForHumans() ?? '—' }}</td>
                <td>{{ $device->revoked_at ? 'Yes' : 'No' }}</td>
                <td>
                    @if (! $device->revoked_at)
                        @can('revoke', $device)
                            <form method="POST" action="{{ route('devices.revoke', $device) }}" onsubmit="return confirm('Revoke this device? The phone will stop reporting.')">
                                @csrf<button class="danger small" type="submit">{{ __('ui.drivers.revoke') }}</button>
                            </form>
                        @endcan
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5">{{ __('ui.drivers.no_devices') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <h2>{{ __('ui.nav.routes') }}</h2>
    <ul>
    @forelse ($driver->routes as $route)
        <li><a href="{{ route('routes.show', $route) }}">{{ $route->service_date->toDateString() }} — {{ $route->title ?: 'Route #'.$route->id }}</a> <span class="badge">{{ $route->status->label() }}</span></li>
    @empty
        <li>{{ __('ui.drivers.no_routes') }}</li>
    @endforelse
    </ul>
</div>
@endsection
