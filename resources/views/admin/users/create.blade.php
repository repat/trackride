@extends('layouts.app')

@section('content')
<h1>New user</h1>
<div class="card">
<form method="POST" action="{{ route('users.store') }}">
    @csrf
    @include('admin.users._form')
    <div class="actions"><button type="submit">Create user</button></div>
</form>
</div>
@endsection
