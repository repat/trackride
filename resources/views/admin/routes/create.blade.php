@extends('layouts.app')

@section('content')
<h1>{{ __('ui.routes.new_route') }}</h1>
<div class="card">
<form method="POST" action="{{ route('routes.store') }}">
    @csrf
    @include('admin.routes._form')
    <div class="actions"><button type="submit">{{ __('ui.routes.create_route') }}</button></div>
</form>
</div>
@endsection
