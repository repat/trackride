@extends('layouts.app')

@section('content')
<h1>Company settings</h1>
<div class="card">
<form method="POST" action="{{ route('settings.update') }}">
    @csrf
    @method('PUT')
    <h2>Customer visibility</h2>
    <div class="form-grid">
        <label>Default visibility
            <select name="customer_visibility_default">
                @foreach (['private', 'queue', 'eta', 'live'] as $mode)
                    <option value="{{ $mode }}" @selected($settings->customer_visibility_default->value === $mode)>{{ \App\Enums\VisibilityMode::from($mode)->label() }}</option>
                @endforeach
            </select>
        </label>
        <label>Tracking link TTL (hours, blank = until end of service day)
            <input type="number" name="tracking_link_ttl_hours" min="1" value="{{ $settings->tracking_link_ttl_hours }}">
        </label>
        <label>Default service minutes<input type="number" name="default_service_duration_minutes" min="0" value="{{ $settings->default_service_duration_minutes }}"></label>
        <label>Default travel buffer minutes<input type="number" name="default_travel_buffer_minutes" min="0" value="{{ $settings->default_travel_buffer_minutes }}"></label>
        <label>Contact phone<input name="contact_phone" value="{{ $settings->contact_phone }}"></label>
        <label>Contact URL<input name="contact_url" value="{{ $settings->contact_url }}"></label>
        <label>Map tile URL (blank disables maps)<input name="map_tile_url" value="{{ $settings->map_tile_url }}" placeholder="https://tile.openstreetmap.org/{z}/{x}/{y}.png"></label>
    </div>
    <label class="inline"><input type="checkbox" name="live_location_enabled" value="1" @checked($settings->live_location_enabled)> Enable live location (master switch)</label><br>
    <label class="inline"><input type="checkbox" name="show_driver_name" value="1" @checked($settings->show_driver_name)> Show driver name to customers</label><br>
    <label class="inline"><input type="checkbox" name="geocoding_enabled" value="1" @checked($settings->geocoding_enabled)> Enable address geocoding (sends stop addresses to the configured provider)</label>

    <h2>Location retention</h2>
    <label class="inline"><input type="checkbox" name="location_history_enabled" value="1" @checked($settings->location_history_enabled)> Store location history (default: latest only)</label>
    <label>Retention days (history)<input type="number" name="location_retention_days" min="0" value="{{ $settings->location_retention_days }}"></label>

    <h2>E-mail (SMTP)</h2>
    <p class="muted">Stored encrypted in the database. Gmail/Workspace: use an App Password (2FA required) and the account e-mail as From address. Leave the password blank to keep the saved one.</p>
    <label class="inline"><input type="checkbox" name="mail_enabled" value="1" @checked($settings->mail_enabled)> Enable database SMTP settings</label>
    <div class="form-grid">
        <label>Host<input name="mail_host" value="{{ $settings->mail_host }}" placeholder="smtp.gmail.com"></label>
        <label>Port<input type="number" name="mail_port" value="{{ $settings->mail_port }}"></label>
        <label>Encryption
            <select name="mail_encryption">
                @foreach (['tls', 'ssl', 'none'] as $enc)
                    <option value="{{ $enc }}" @selected($settings->mail_encryption === $enc)>{{ $enc }}</option>
                @endforeach
            </select>
        </label>
        <label>Username<input name="mail_username" value="{{ $settings->mail_username }}"></label>
        <label>Password<input type="password" name="mail_password" value="" autocomplete="new-password" placeholder="{{ $settings->mail_password ? '•••••••• (saved)' : '' }}"></label>
        <label>From address<input type="email" name="mail_from_address" value="{{ $settings->mail_from_address }}"></label>
        <label>From name<input name="mail_from_name" value="{{ $settings->mail_from_name }}"></label>
    </div>
    <div class="actions"><button type="submit">Save settings</button></div>
</form>
</div>

<div class="card">
    <h2>Test e-mail</h2>
    <form method="POST" action="{{ route('settings.mail.test') }}" class="form-grid">
        @csrf
        <label>Recipient<input type="email" name="recipient" value="{{ auth()->user()->email }}" required></label>
        <div><button class="secondary" type="submit">Send test e-mail</button></div>
    </form>
</div>
@endsection
