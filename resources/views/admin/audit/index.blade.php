@extends('layouts.app')

@section('content')
<h1>Audit log</h1>
<div class="card">
<table>
    <thead><tr><th>When</th><th>Actor</th><th>Action</th><th>Subject</th></tr></thead>
    <tbody>
    @forelse ($events as $event)
        <tr>
            <td>{{ $event->created_at?->format('Y-m-d H:i') }}</td>
            <td>{{ $event->actor_type }} #{{ $event->actor_id ?? '—' }}</td>
            <td>{{ $event->action }}</td>
            <td>{{ $event->subject_type ? class_basename($event->subject_type).' #'.$event->subject_id : '—' }}</td>
        </tr>
    @empty
        <tr><td colspan="4">No audit events yet.</td></tr>
    @endforelse
    </tbody>
</table>
{{ $events->links() }}
</div>
@endsection
