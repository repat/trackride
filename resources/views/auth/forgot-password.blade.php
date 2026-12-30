@extends('layouts.guest')

@section('content')
<div class="card">
    <h1>{{ __('ui.auth.forgot_title') }}</h1>
    <p class="muted">{{ __('ui.auth.forgot_text') }}</p>
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <label>{{ __('ui.auth.email') }}
            <input type="email" name="email" value="{{ old('email') }}" required autofocus>
        </label>
        <div class="actions"><button type="submit">{{ __('ui.auth.send_reset_link') }}</button></div>
    </form>
    <p><a href="{{ route('login') }}">{{ __('ui.auth.back_to_sign_in') }}</a></p>
</div>
@endsection
