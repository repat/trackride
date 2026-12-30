@extends('layouts.app')

@section('content')
<h1>{{ $route->title ?: 'Route #'.$route->id }}</h1>
<div class="card">
    <p>
        {{ $route->service_date->toDateString() }} ·
        Driver: <a href="{{ route('drivers.show', $route->driver) }}">{{ $route->driver?->name }}</a> ·
        <span class="badge">{{ $route->status->label() }}</span>
        @if ($route->scheduled_start_at) · from {{ $route->scheduled_start_at->format('H:i') }} @endif
        @if ($route->started_at) · started {{ $route->started_at->format('H:i') }} @endif
        @if ($route->completed_at) · completed {{ $route->completed_at->format('H:i') }} @endif
    </p>
    @if ($route->notes)<p>{{ $route->notes }}</p>@endif

    <div class="actions">
        <a class="btn secondary" href="{{ route('routes.edit', $route) }}">Edit route</a>
        @if ($route->status->value === 'draft' || $route->status->value === 'scheduled')
            <form method="POST" action="{{ route('routes.start', $route) }}">@csrf<button type="submit">Start route</button></form>
        @endif
        @if ($route->status->value === 'active')
            <form method="POST" action="{{ route('routes.end', $route) }}" onsubmit="return confirm('Complete this route?')">@csrf<button type="submit" class="secondary">Complete route</button></form>
        @endif
        @unless (in_array($route->status->value, ['completed', 'cancelled']))
            <form method="POST" action="{{ route('routes.destroy', $route) }}" onsubmit="return confirm('Cancel this route?')">@csrf @method('DELETE')<button type="submit" class="danger">Cancel route</button></form>
        @endunless
    </div>

    @if (session('tracking_raw'))
        <div class="flash">
            <strong>New tracking link (copy now, shown once):</strong><br>
            <a href="{{ route('customer.tracking', session('tracking_raw')) }}" target="_blank">{{ route('customer.tracking', session('tracking_raw')) }}</a>
        </div>
    @endif
</div>

<div class="card">
    <h2>Driver handoff (QR code)</h2>
    <p class="muted">
        Driver: {{ $route->driver?->name }}
        @if ($route->driver?->email)
            · {{ $route->driver->email }}
        @else
            · <span class="error">no e-mail on file — add one to e-mail the QR, or use download</span>
        @endif
    </p>
    <div class="actions">
        <a class="btn" href="{{ route('routes.import_token.show', $route) }}">Open route QR page</a>
        <form method="POST" action="{{ route('routes.import_token.email', $route) }}">
            @csrf
            <button type="submit" class="secondary" {{ $route->driver?->email ? '' : 'disabled' }}>E-mail QR to driver</button>
        </form>
        <form method="POST" action="{{ route('routes.import_token.download', $route) }}">
            @csrf
            <button type="submit" class="secondary">Download QR image</button>
        </form>
    </div>
</div>

<div class="card">
    <h2>Stops ({{ $route->stops->count() }})</h2>
    <p class="muted">Use ↑/↓ on pending stops, then save the order. Completed/skipped stops keep their historical position.</p>

    {{-- Stop cards contain their own forms, so they must NOT be nested inside the reorder form. --}}
    <div id="pending-stops">
        @foreach ($route->stops as $stop)
            @include('admin.routes._stop', ['stop' => $stop])
        @endforeach
    </div>
    <form method="POST" action="{{ route('routes.stops.reorder', $route) }}" id="reorder-form">
        @csrf
        <div id="reorder-inputs"></div>
        <div class="actions"><button type="button" id="save-order-btn">Save order</button></div>
    </form>
</div>

<div class="card">
    <h2>Add stop</h2>
    <form method="POST" action="{{ route('routes.stops.store', $route) }}">
        @csrf
        <div class="form-grid">
            <label>Customer name *<input name="customer_name" required></label>
            <label>Phone<input name="customer_phone"></label>
            <label>Address *<input name="address_line" required></label>
            <label>Postal code *<input name="postal_code" required></label>
            <label>City *<input name="city" required></label>
            <label>Country
                <select name="country_code">
                    @foreach (config('countries') as $code => $countryName)
                        <option value="{{ $code }}" @selected(old('country_code', 'DE') === $code)>{{ $countryName }} ({{ $code }})</option>
                    @endforeach
                </select>
            </label>
            <label>Latitude<input name="latitude" inputmode="decimal"></label>
            <label>Longitude<input name="longitude" inputmode="decimal"></label>
            <label>Service minutes<input type="number" name="service_duration_minutes" min="0"></label>
            <label>Buffer minutes<input type="number" name="buffer_minutes" min="0" value="0"></label>
            <label>Visibility override
                <select name="visibility_mode">
                    <option value="">inherit company</option>
                    @foreach (['private', 'queue', 'eta', 'live'] as $mode)
                        <option value="{{ $mode }}">{{ \App\Enums\VisibilityMode::from($mode)->label() }}</option>
                    @endforeach
                </select>
            </label>
            <label>Instructions<textarea name="instructions" rows="2"></textarea></label>
        </div>
        <div class="actions"><button type="submit">Add stop</button></div>
    </form>
</div>

@push('scripts')
<script>
    document.getElementById('save-order-btn')?.addEventListener('click', () => {
        const container = document.getElementById('reorder-inputs');
        container.innerHTML = '';
        document.querySelectorAll('#pending-stops [data-stop-row][data-pending-stop]').forEach((row) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'stop_ids[]';
            input.value = row.dataset.stopId;
            container.appendChild(input);
        });
        document.getElementById('reorder-form').requestSubmit();
    });

    document.querySelectorAll('[data-move]').forEach((button) => {
        button.addEventListener('click', () => {
            const row = button.closest('[data-stop-row]');
            const sibling = button.dataset.move === 'up' ? row.previousElementSibling : row.nextElementSibling;
            if (!sibling) return;
            if (button.dataset.move === 'up') {
                row.parentNode.insertBefore(row, sibling);
            } else {
                row.parentNode.insertBefore(sibling, row);
            }
        });
    });
</script>
@if ($route->company->settings?->map_tile_url)
    @vite('resources/js/stop-map.js')
@endif
@endpush
@endsection
