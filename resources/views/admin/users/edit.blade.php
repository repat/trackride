@extends('layouts.app')

@section('content')
<h1>Edit user</h1>
<div class="card">
<form method="POST" action="{{ route('users.update', $user) }}">
    @csrf
    @method('PUT')
    @include('admin.users._form')
    <div class="actions"><button type="submit">Save</button></div>
</form>
</div>
@endsection
