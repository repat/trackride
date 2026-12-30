@extends('layouts.guest')

@section('content')
<div class="card">
    <h1>Forgot password</h1>
    <p class="muted">Enter your e-mail address and we will send you a password reset link.</p>
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <label>E-mail
            <input type="email" name="email" value="{{ old('email') }}" required autofocus>
        </label>
        <div class="actions"><button type="submit">Send reset link</button></div>
    </form>
    <p><a href="{{ route('login') }}">Back to sign in</a></p>
</div>
@endsection
