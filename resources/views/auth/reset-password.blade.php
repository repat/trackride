@extends('layouts.guest')

@section('content')
<div class="card">
    <h1>{{ __('ui.auth.reset_title') }}</h1>
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label>{{ __('ui.auth.email') }}
            <input type="email" name="email" value="{{ old('email', $email) }}" required>
        </label>
        <label>{{ __('ui.auth.new_password') }}
            <input type="password" name="password" required autofocus autocomplete="new-password">
        </label>
        <label>{{ __('ui.auth.confirm_new_password') }}
            <input type="password" name="password_confirmation" required autocomplete="new-password">
        </label>
        <div class="actions"><button type="submit">{{ __('ui.auth.reset_title') }}</button></div>
    </form>
</div>
@endsection
