@extends('layouts.app')

@section('content')
<h1>New route</h1>
<div class="card">
<form method="POST" action="{{ route('routes.store') }}">
    @csrf
    @include('admin.routes._form')
    <div class="actions"><button type="submit">Create route</button></div>
</form>
</div>
@endsection
