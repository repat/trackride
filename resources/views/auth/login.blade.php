@extends('layouts.guest')

@section('content')
<div class="card">
    <h1>{{ __('ui.auth.sign_in_title') }}</h1>
    <form method="POST" action="{{ route('login.attempt') }}">
        @csrf
        <label>{{ __('ui.auth.email') }}
            <input type="email" name="email" value="{{ old('email') }}" required autofocus>
        </label>
        <label>{{ __('ui.auth.password') }}
            <input type="password" name="password" required>
        </label>
        <label class="inline"><input type="checkbox" name="remember" value="1"> {{ __('ui.auth.remember_me') }}</label>
        <div class="actions"><button type="submit">{{ __('ui.auth.sign_in') }}</button></div>
    </form>
    <p><a href="{{ route('password.request') }}">{{ __('ui.auth.forgot_password') }}</a></p>
</div>
@endsection
