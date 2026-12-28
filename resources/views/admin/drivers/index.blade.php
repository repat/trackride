@extends('layouts.app')

@section('content')
<h1>Drivers</h1>
<div class="actions"><a class="btn" href="{{ route('drivers.create') }}">New driver</a></div>
<div class="card">
<table>
    <thead><tr><th>Name</th><th>Phone</th><th>Status</th><th>Devices</th><th></th></tr></thead>
    <tbody>
    @forelse ($drivers as $driver)
        <tr>
            <td><a href="{{ route('drivers.show', $driver) }}">{{ $driver->name }}</a></td>
            <td>{{ $driver->phone ?? '—' }}</td>
            <td><span class="badge">{{ $driver->status }}</span></td>
            <td>{{ $driver->devices->count() }}</td>
            <td><a href="{{ route('drivers.edit', $driver) }}">Edit</a></td>
        </tr>
    @empty
        <tr><td colspan="5">No drivers yet.</td></tr>
    @endforelse
    </tbody>
</table>
{{ $drivers->links() }}
</div>
@endsection
