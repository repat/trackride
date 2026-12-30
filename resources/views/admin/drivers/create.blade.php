@extends('layouts.app')

@section('content')
<h1>{{ __('ui.drivers.new_driver') }}</h1>
<div class="card">
<form method="POST" action="{{ route('drivers.store') }}">
    @csrf
    @include('admin.drivers._form')
    <div class="actions"><button type="submit">{{ __('ui.drivers.create_driver') }}</button></div>
</form>
</div>
@endsection
