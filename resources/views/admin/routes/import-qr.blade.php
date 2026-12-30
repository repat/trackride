@extends('layouts.app')

@section('content')
<h1>{{ __('ui.routes.qr_for') }} {{ $route->driver?->name }}</h1>

@if (session('import_warning'))
    <div class="card" style="border-color:#f59e0b">{{ session('import_warning') }}</div>
@endif

<div class="card">
    <p>
        Route <strong>{{ $route->title ?: 'Route #'.$route->id }}</strong> · {{ $route->service_date->toDateString() }} ·
        expires {{ $token?->expires_at?->format('d.m.Y H:i') }}
        @if ($token?->used_at) · already used by a device @endif
    </p>
    <p class="muted">
        Scan this code with the TrackRide app on the driver's work phone. The code contains only a
        short-lived token — the route itself is loaded from the server after scanning, and only the
        paired phone of this driver can use it. E-mailing it to the driver (work or private phone)
        is safe for the same reason; anyone else scanning it gets nothing.
    </p>
    <div class="qr-box">{!! $qrSvg !!}</div>

    <div class="actions">
        <form method="POST" action="{{ route('routes.import_token.download', $route) }}">
            @csrf
            <button type="submit">{{ __('ui.routes.download_qr') }}</button>
        </form>
        <form method="POST" action="{{ route('routes.import_token.email', $route) }}">
            @csrf
            <button type="submit" {{ $route->driver?->email ? '' : 'disabled' }}>
                E-mail to {{ $route->driver?->email ?? 'driver (no e-mail on file)' }}
            </button>
        </form>
        <form method="POST" action="{{ route('routes.import_token.revoke', $route) }}" onsubmit="return confirm('Revoke this QR token? Previously shared codes stop working.')">
            @csrf
            @method('DELETE')
            <button type="submit" class="danger">Revoke token</button>
        </form>
        <a class="btn secondary" href="{{ route('routes.show', $route) }}">Back to route</a>
    </div>
    <p class="muted">Opening this page again with a fresh session rotates the token (old codes stop working). Use Download/E-mail from here to share the current code.</p>
</div>
@endsection
