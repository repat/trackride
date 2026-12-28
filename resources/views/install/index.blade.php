@extends('layouts.guest')

@section('content')
<div class="card">
    <h1>Install TrackRide</h1>
    <h2>Host check</h2>
    <ul>
        @foreach ($checks as $name => $check)
            <li>{{ $check['ok'] ? '✓' : '✗' }} {{ $check['detail'] }}</li>
        @endforeach
    </ul>
    <form method="POST" action="{{ route('install.store') }}">
        @csrf
        <h2>Database (MySQL/MariaDB)</h2>
        <p class="muted">Create the database in your hosting panel first, then enter its credentials here. TrackRide tests the connection before writing anything — if the test fails, nothing is changed.</p>
        <label>DB host *<input name="db_host" value="{{ old('db_host', config('database.connections.mysql.host', '127.0.0.1')) }}" required></label>
        <label>DB port<input name="db_port" type="number" value="{{ old('db_port', config('database.connections.mysql.port', 3306)) }}"></label>
        <label>DB database *<input name="db_database" value="{{ old('db_database') }}" required></label>
        <label>DB username *<input name="db_username" value="{{ old('db_username') }}" required></label>
        <label>DB password<input type="password" name="db_password" autocomplete="new-password"></label>
        <h2>Company &amp; administrator</h2>
        <label>Company name *<input name="company_name" value="{{ old('company_name') }}" required></label>
        <label>Timezone<input name="timezone" value="{{ old('timezone', 'Europe/Berlin') }}"></label>
        <label>Language
            <select name="locale">
                <option value="de" @selected(old('locale', 'de') === 'de')>Deutsch</option>
                <option value="en" @selected(old('locale') === 'en')>English</option>
            </select>
        </label>
        <label>Administrator name *<input name="admin_name" value="{{ old('admin_name') }}" required></label>
        <label>Administrator e-mail *<input type="email" name="admin_email" value="{{ old('admin_email') }}" required></label>
        <label>Password *<input type="password" name="admin_password" required></label>
        <label>Confirm password *<input type="password" name="admin_password_confirmation" required></label>
        <p class="muted">After install, database migrations have run and this installer disables itself. Configure SMTP, map and visibility settings in Settings after signing in.</p>
        <div class="actions"><button type="submit">Install</button></div>
    </form>
</div>
@endsection
