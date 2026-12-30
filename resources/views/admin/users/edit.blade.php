@extends('layouts.app')

@section('content')
<h1>{{ __('ui.users.edit_user') }}</h1>
<div class="card">
<form method="POST" action="{{ route('users.update', $user) }}">
    @csrf
    @method('PUT')
    @include('admin.users._form')
    <div class="actions"><button type="submit">{{ __('ui.common.save') }}</button></div>
</form>
</div>
@endsection
