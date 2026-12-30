<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Link expired · TrackRide</title>
    @vite(['resources/css/app.css'])
</head>
<body>
<main class="customer-wrap">
    <div class="card">
        <div class="big-status">{{ __('ui.customer.expired_title') }}</div>
        <p>{{ __('ui.customer.expired_text') }}</p>
    </div>
</main>
</body>
</html>
