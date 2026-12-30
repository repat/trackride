@extends('layouts.guest')

@section('content')
<div class="card">
    <h1>Reset password</h1>
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label>E-mail
            <input type="email" name="email" value="{{ old('email', $email) }}" required>
        </label>
        <label>New password
            <input type="password" name="password" required autofocus autocomplete="new-password">
        </label>
        <label>Confirm new password
            <input type="password" name="password_confirmation" required autocomplete="new-password">
        </label>
        <div class="actions"><button type="submit">Reset password</button></div>
    </form>
</div>
@endsection
