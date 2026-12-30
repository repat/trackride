@extends('layouts.app')

@section('content')
<h1>{{ $driver->name }}</h1>
<div class="card">
    <p><span class="badge">{{ $driver->status }}</span> {{ $driver->phone ?? '' }} {{ $driver->email ?? '' }}</p>
    @if ($driver->notes)<p>{{ $driver->notes }}</p>@endif
    <div class="actions">
        <a class="btn secondary" href="{{ route('drivers.edit', $driver) }}">Edit</a>
        @can('pair', [\App\Models\DriverDevice::class, $driver])
            <form method="POST" action="{{ route('drivers.pairing.store', $driver) }}">@csrf<button type="submit">Pair phone (QR code)</button></form>
        @endcan
    </div>
    <h2>Devices</h2>
    <table>
        <thead><tr><th>Label</th><th>Paired</th><th>Last seen</th><th>Revoked</th><th></th></tr></thead>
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
                                @csrf<button class="danger small" type="submit">Revoke</button>
                            </form>
                        @endcan
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5">No paired devices.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <h2>Routes</h2>
    <ul>
    @forelse ($driver->routes as $route)
        <li><a href="{{ route('routes.show', $route) }}">{{ $route->service_date->toDateString() }} — {{ $route->title ?: 'Route #'.$route->id }}</a> <span class="badge">{{ $route->status->label() }}</span></li>
    @empty
        <li>No routes.</li>
    @endforelse
    </ul>
</div>
@endsection
