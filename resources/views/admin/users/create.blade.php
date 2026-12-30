@extends('layouts.app')

@section('content')
<h1>{{ __('ui.users.new_user') }}</h1>
<div class="card">
<form method="POST" action="{{ route('users.store') }}">
    @csrf
    @include('admin.users._form')
    <div class="actions"><button type="submit">{{ __('ui.users.create_user') }}</button></div>
</form>
</div>
@endsection
