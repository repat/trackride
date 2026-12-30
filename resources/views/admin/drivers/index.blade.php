@extends('layouts.app')

@section('content')
<h1>{{ __('ui.nav.drivers') }}</h1>
<div class="actions"><a class="btn" href="{{ route('drivers.create') }}">{{ __('ui.drivers.new_driver') }}</a></div>
<div class="card">
<table>
    <thead><tr><th>{{ __('ui.common.name') }}</th><th>{{ __('ui.common.phone') }}</th><th>{{ __('ui.dashboard.status') }}</th><th>{{ __('ui.drivers.devices') }}</th><th></th></tr></thead>
    <tbody>
    @forelse ($drivers as $driver)
        <tr>
            <td><a href="{{ route('drivers.show', $driver) }}">{{ $driver->name }}</a></td>
            <td>{{ $driver->phone ?? '—' }}</td>
            <td><span class="badge">{{ __('ui.plain_status.'.$driver->status) }}</span></td>
            <td>{{ $driver->devices->count() }}</td>
            <td><a href="{{ route('drivers.edit', $driver) }}">{{ __('ui.common.edit') }}</a></td>
        </tr>
    @empty
        <tr><td colspan="5">{{ __('ui.dashboard.no_drivers') }}</td></tr>
    @endforelse
    </tbody>
</table>
{{ $drivers->links() }}
</div>
@endsection
