@extends('layouts.app')

@section('content')
<h1>New driver</h1>
<div class="card">
<form method="POST" action="{{ route('drivers.store') }}">
    @csrf
    @include('admin.drivers._form')
    <div class="actions"><button type="submit">Create driver</button></div>
</form>
</div>
@endsection
