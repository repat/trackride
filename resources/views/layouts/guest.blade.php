<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'TrackRide' }} · TrackRide</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div style="text-align:right;margin-bottom:0.75rem">
    <form method="POST" action="{{ route('locale.update') }}" style="display:inline">
        @csrf
        <select name="locale" onchange="this.form.submit()" aria-label="Language">
            <option value="de" @selected(app()->getLocale() === 'de')>Deutsch</option>
            <option value="en" @selected(app()->getLocale() === 'en')>English</option>
        </select>
    </form>
</div>
<main class="container" style="max-width:560px">
    @if (session('status'))
        <div class="flash">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="card">
            @foreach ($errors->all() as $error)
                <div class="error">{{ $error }}</div>
            @endforeach
        </div>
    @endif
    @yield('content')
</main>
</body>
</html>
