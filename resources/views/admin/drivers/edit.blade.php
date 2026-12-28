@extends('layouts.app')

@section('content')
<h1>Edit driver</h1>
<div class="card">
<form method="POST" action="{{ route('drivers.update', $driver) }}">
    @csrf
    @method('PUT')
    @include('admin.drivers._form')
    <div class="actions"><button type="submit">Save</button></div>
</form>
</div>
@endsection
