<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Your appointment · {{ $companyName }}</title>
    @vite(['resources/css/app.css', 'resources/js/customer-tracking.js'])
</head>
<body>
<main class="customer-wrap" data-tracking-root data-url="{{ url('/api/v1/public/tracking/'.$token) }}" data-tile-url="{{ $mapTileUrl }}">
    <div class="card">
        <div class="muted">{{ $companyName }}</div>
        <div class="big-status" id="tracking-status">Loading…</div>
        <p id="tracking-queue"></p>
        <p id="tracking-eta"></p>
        <div id="tracking-map" class="stop-map" style="display:none"></div>
        <p class="muted" id="tracking-updated"></p>
        @if ($contactPhone || $contactUrl)
            <p>
                @if ($contactPhone) <a href="tel:{{ $contactPhone }}">{{ $contactPhone }}</a> @endif
                @if ($contactUrl) · <a href="{{ $contactUrl }}" target="_blank" rel="noopener">Company website</a> @endif
            </p>
        @endif
        <p class="muted">This page updates automatically. You only see your own appointment.</p>
    </div>
</main>
</body>
</html>
