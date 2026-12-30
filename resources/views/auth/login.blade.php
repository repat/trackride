@extends('layouts.guest')

@section('content')
<div class="card">
    <h1>TrackRide sign in</h1>
    <form method="POST" action="{{ route('login.attempt') }}">
        @csrf
        <label>E-mail
            <input type="email" name="email" value="{{ old('email') }}" required autofocus>
        </label>
        <label>Password
            <input type="password" name="password" required>
        </label>
        <label class="inline"><input type="checkbox" name="remember" value="1"> Remember me</label>
        <div class="actions"><button type="submit">Sign in</button></div>
    </form>
    <p><a href="{{ route('password.request') }}">Forgot your password?</a></p>
</div>
@endsection
