@extends('layouts.app')

@section('content')
<h1>{{ __('ui.nav.audit_log') }}</h1>
<div class="card">
<table>
    <thead><tr><th>{{ __('ui.audit.when') }}</th><th>{{ __('ui.audit.actor') }}</th><th>{{ __('ui.audit.action') }}</th><th>{{ __('ui.audit.subject') }}</th></tr></thead>
    <tbody>
    @forelse ($events as $event)
        <tr>
            <td>{{ $event->created_at?->format('Y-m-d H:i') }}</td>
            <td>{{ $event->actor_type }} #{{ $event->actor_id ?? '—' }}</td>
            <td>{{ $event->action }}</td>
            <td>{{ $event->subject_type ? class_basename($event->subject_type).' #'.$event->subject_id : '—' }}</td>
        </tr>
    @empty
        <tr><td colspan="4">{{ __('ui.audit.no_events') }}</td></tr>
    @endforelse
    </tbody>
</table>
{{ $events->links() }}
</div>
@endsection
