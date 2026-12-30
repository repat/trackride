@extends('layouts.app')

@section('content')
<h1>{{ __('ui.drivers.pair_phone_for') }} {{ $driver->name }}</h1>
<div class="card">
    <p>{{ __('ui.drivers.pair_intro') }} <strong>{{ __('ui.drivers.pair_minutes') }}</strong>. Only one active device per driver is kept — pairing revokes any previously paired phone.</p>
    <div class="qr-box">{!! $qrSvg !!}</div>
    <p class="muted">{{ __('ui.drivers.pair_expires') }}</p>
    <div class="actions"><a class="btn secondary" href="{{ route('drivers.show', $driver) }}">{{ __('ui.drivers.back_to_driver') }}</a></div>
</div>
@endsection
