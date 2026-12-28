@extends('layouts.app')

@section('content')
<h1>Pair phone for {{ $driver->name }}</h1>
<div class="card">
    <p>Scan this QR code with the TrackRide app on the driver's phone within <strong>10 minutes</strong>. Only one active device per driver is kept — pairing revokes any previously paired phone.</p>
    <div class="qr-box">{!! $qrSvg !!}</div>
    <p class="muted">The code expires soon. Generate a new one if scanning fails.</p>
    <div class="actions"><a class="btn secondary" href="{{ route('drivers.show', $driver) }}">Back to driver</a></div>
</div>
@endsection
