@extends('layouts.app')

@section('content')
<h1>Edit route</h1>
<div class="card">
<form method="POST" action="{{ route('routes.update', $route) }}">
    @csrf
    @method('PUT')
    @include('admin.routes._form')
    <div class="actions"><button type="submit">Save</button></div>
</form>
</div>
@endsection
