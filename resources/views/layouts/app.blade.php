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
                <a href="{{ route('platform.dashboard') }}">{{ __('ui.nav.companies') }}</a>
            @else
                <a href="{{ route('dashboard') }}">{{ __('ui.nav.dashboard') }}</a>
                <a href="{{ route('drivers.index') }}">{{ __('ui.nav.drivers') }}</a>
                <a href="{{ route('routes.index') }}">{{ __('ui.nav.routes') }}</a>
                <a href="{{ route('settings.index') }}">{{ __('ui.nav.settings') }}</a>
                @if (auth()->user()->isCompanyAdmin())
                    <a href="{{ route('users.index') }}">{{ __('ui.nav.users') }}</a>
                    <a href="{{ route('audit.index') }}">{{ __('ui.nav.audit_log') }}</a>
                @endif
            @endif
<form method="POST" action="{{ route('locale.update') }}" style="display:inline">
                @csrf
                <select name="locale" onchange="this.form.submit()" aria-label="Language">
                    <option value="de" @selected(app()->getLocale() === 'de')>Deutsch</option>
                    <option value="en" @selected(app()->getLocale() === 'en')>English</option>
                </select>
            </form>
                        <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="secondary small">{{ __('ui.nav.logout') }} ({{ auth()->user()->name }})</button>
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
