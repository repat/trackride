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
        <div class="big-status">This tracking link has expired</div>
        <p>The link may have been revoked, rotated, or the appointment day has ended. Please contact the company directly if you need an update.</p>
    </div>
</main>
</body>
</html>
