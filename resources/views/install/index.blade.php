@extends('layouts.guest')

@section('content')
<div class="card">
    <h1>{{ __('ui.install.title') }}</h1>
    <h2>{{ __('ui.install.host_check') }}</h2>
    <ul>
        @foreach ($checks as $name => $check)
            <li>{{ $check['ok'] ? '✓' : '✗' }} {{ $check['detail'] }}</li>
        @endforeach
    </ul>
    <form method="POST" action="{{ route('install.store') }}">
        @csrf
        <h2>{{ __('ui.install.database') }}</h2>
        <p class="muted">{{ __('ui.install.database_text') }}</p>
        <label>{{ __('ui.install.db_host') }} *<input name="db_host" value="{{ old('db_host', config('database.connections.mysql.host', '127.0.0.1')) }}" required></label>
        <label>{{ __('ui.install.db_port') }}<input name="db_port" type="number" value="{{ old('db_port', config('database.connections.mysql.port', 3306)) }}"></label>
        <label>{{ __('ui.install.db_database') }} *<input name="db_database" value="{{ old('db_database') }}" required></label>
        <label>{{ __('ui.install.db_username') }} *<input name="db_username" value="{{ old('db_username') }}" required></label>
        <label>{{ __('ui.install.db_password') }}<input type="password" name="db_password" autocomplete="new-password"></label>
        <h2>Company &amp; administrator</h2>
        <label>{{ __('ui.install.company_name') }} *<input name="company_name" value="{{ old('company_name') }}" required></label>
        <label>{{ __('ui.install.timezone') }}<input name="timezone" value="{{ old('timezone', 'Europe/Berlin') }}"></label>
        <label>{{ __('ui.users.language') }}
            <select name="locale">
                <option value="de" @selected(old('locale', 'de') === 'de')>Deutsch</option>
                <option value="en" @selected(old('locale') === 'en')>English</option>
            </select>
        </label>
        <label>{{ __('ui.install.admin_name') }} *<input name="admin_name" value="{{ old('admin_name') }}" required></label>
        <label>{{ __('ui.install.admin_email') }} *<input type="email" name="admin_email" value="{{ old('admin_email') }}" required></label>
        <label>{{ __('ui.auth.password') }} *<input type="password" name="admin_password" required></label>
        <label>{{ __('ui.users.confirm_password') }} *<input type="password" name="admin_password_confirmation" required></label>
        <p class="muted">{{ __('ui.install.after_text') }}</p>
        <div class="actions"><button type="submit">{{ __('ui.install.install_button') }}</button></div>
    </form>
</div>
@endsection
