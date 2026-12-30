<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'TrackRide' }} · TrackRide</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body>
<header class="topbar">
    <div class="container">
        <a class="brand" href="{{ auth()->user()?->isPlatformAdmin() ? route('platform.dashboard') : route('dashboard') }}">TrackRide</a>
        @auth
            @if (auth()->user()->isPlatformAdmin())
                <a href="{{ route('platform.dashboard') }}">Companies</a>
            @else
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <a href="{{ route('drivers.index') }}">Drivers</a>
                <a href="{{ route('routes.index') }}">Routes</a>
                <a href="{{ route('settings.index') }}">Settings</a>
                @if (auth()->user()->isCompanyAdmin())
                    <a href="{{ route('users.index') }}">Users</a>
                    <a href="{{ route('audit.index') }}">Audit log</a>
                @endif
            @endif
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="secondary small">Log out ({{ auth()->user()->name }})</button>
            </form>
        @endauth
    </div>
</header>
<main class="container">
    @if (session('status'))
        <div class="flash">{{ session('status') }}</div>
    @endif
    @if (session('import_warning'))
        <div class="flash" style="background:#fef3c7;border-color:#f59e0b">{{ session('import_warning') }}</div>
    @endif
    @if ($errors->any())
        <div class="card">
            <strong>Please fix the following:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li class="error">{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    @yield('content')
</main>
@stack('scripts')
</body>
</html>
