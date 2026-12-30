@extends('layouts.app')

@section('content')
<h1>{{ __('ui.settings.company_settings') }}</h1>
<div class="card">
<form method="POST" action="{{ route('settings.update') }}">
    @csrf
    @method('PUT')
    <h2>{{ __('ui.settings.customer_visibility') }}</h2>
    <div class="form-grid">
        <label>{{ __('ui.settings.default_visibility') }}
            <select name="customer_visibility_default">
                @foreach (['private', 'queue', 'eta', 'live'] as $mode)
                    <option value="{{ $mode }}" @selected($settings->customer_visibility_default->value === $mode)>{{ \App\Enums\VisibilityMode::from($mode)->label() }}</option>
                @endforeach
            </select>
        </label>
        <label>{{ __('ui.settings.link_ttl') }}
            <input type="number" name="tracking_link_ttl_hours" min="1" value="{{ $settings->tracking_link_ttl_hours }}">
        </label>
        <label>{{ __('ui.settings.default_service_minutes') }}<input type="number" name="default_service_duration_minutes" min="0" value="{{ $settings->default_service_duration_minutes }}"></label>
        <label>{{ __('ui.settings.default_travel_buffer') }}<input type="number" name="default_travel_buffer_minutes" min="0" value="{{ $settings->default_travel_buffer_minutes }}"></label>
        <label>{{ __('ui.settings.contact_phone') }}<input name="contact_phone" value="{{ $settings->contact_phone }}"></label>
        <label>{{ __('ui.settings.contact_url') }}<input name="contact_url" value="{{ $settings->contact_url }}"></label>
        <label>{{ __('ui.settings.map_tile_url') }}<input name="map_tile_url" value="{{ $settings->map_tile_url }}" placeholder="https://tile.openstreetmap.org/{z}/{x}/{y}.png"></label>
    </div>
    <label class="inline"><input type="checkbox" name="live_location_enabled" value="1" @checked($settings->live_location_enabled)> {{ __('ui.settings.live_enabled') }}</label><br>
    <label class="inline"><input type="checkbox" name="show_driver_name" value="1" @checked($settings->show_driver_name)> {{ __('ui.settings.show_driver_name') }}</label><br>
    <label class="inline"><input type="checkbox" name="geocoding_enabled" value="1" @checked($settings->geocoding_enabled)> {{ __('ui.settings.geocoding_enabled') }}</label>

    <h2>{{ __('ui.settings.location_retention') }}</h2>
    <label class="inline"><input type="checkbox" name="location_history_enabled" value="1" @checked($settings->location_history_enabled)> {{ __('ui.settings.store_history') }}</label>
    <label>{{ __('ui.settings.retention_days') }}<input type="number" name="location_retention_days" min="0" value="{{ $settings->location_retention_days }}"></label>

    <h2>{{ __('ui.settings.email_smtp') }}</h2>
    <p class="muted">{{ __('ui.settings.mail_text') }}</p>
    <label class="inline"><input type="checkbox" name="mail_enabled" value="1" @checked($settings->mail_enabled)> {{ __('ui.settings.mail_enabled') }}</label>
    <div class="form-grid">
        <label>{{ __('ui.settings.mail_host') }}<input name="mail_host" value="{{ $settings->mail_host }}" placeholder="smtp.gmail.com"></label>
        <label>{{ __('ui.settings.mail_port') }}<input type="number" name="mail_port" value="{{ $settings->mail_port }}"></label>
        <label>{{ __('ui.settings.mail_encryption') }}
            <select name="mail_encryption">
                @foreach (['tls', 'ssl', 'none'] as $enc)
                    <option value="{{ $enc }}" @selected($settings->mail_encryption === $enc)>{{ $enc }}</option>
                @endforeach
            </select>
        </label>
        <label>{{ __('ui.settings.mail_username') }}<input name="mail_username" value="{{ $settings->mail_username }}"></label>
        <label>{{ __('ui.auth.password') }}<input type="password" name="mail_password" value="" autocomplete="new-password" placeholder="{{ $settings->mail_password ? '•••••••• (saved)' : '' }}"></label>
        <label>{{ __('ui.settings.mail_from_address') }}<input type="email" name="mail_from_address" value="{{ $settings->mail_from_address }}"></label>
        <label>{{ __('ui.settings.mail_from_name') }}<input name="mail_from_name" value="{{ $settings->mail_from_name }}"></label>
    </div>
    <div class="actions"><button type="submit">{{ __('ui.settings.save_settings') }}</button></div>
</form>
</div>

<div class="card">
    <h2>{{ __('ui.settings.test_email_heading') }}</h2>
    <form method="POST" action="{{ route('settings.mail.test') }}" class="form-grid">
        @csrf
        <label>{{ __('ui.settings.recipient') }}<input type="email" name="recipient" value="{{ auth()->user()->email }}" required></label>
        <div><button class="secondary" type="submit">{{ __('ui.settings.send_test_email') }}</button></div>
    </form>
</div>
@endsection
