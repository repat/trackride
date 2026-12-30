@extends('layouts.app')

@section('content')
<h1>{{ __('ui.drivers.edit_driver') }}</h1>
<div class="card">
<form method="POST" action="{{ route('drivers.update', $driver) }}">
    @csrf
    @method('PUT')
    @include('admin.drivers._form')
    <div class="actions"><button type="submit">{{ __('ui.common.save') }}</button></div>
</form>
</div>
@endsection
