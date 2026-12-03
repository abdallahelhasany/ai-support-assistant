@extends('layouts.app')
@section('title', 'Tickets')
@section('content')
<div class="page-head"><h1>Tickets</h1><p class="muted">Questions the assistant could not answer.</p></div>
<div class="tabs">
    @foreach (['open' => 'Open', 'resolved' => 'Resolved', 'all' => 'All'] as $key => $label)
        <a href="{{ route('admin.tickets.index', ['status' => $key]) }}" @class(['active' => $filter === $key])>{{ $label }}</a>
    @endforeach
</div>
<div class="card table-card">
<table>
    <thead><tr><th>#</th><th>Question</th><th class="num">Confidence</th><th class="num">Asked</th><th>Status</th><th>Origin</th></tr></thead>
    <tbody>
    @forelse ($tickets as $ticket)
        <tr>
            <td>{{ $ticket->id }}</td>
            <td><a href="{{ route('admin.tickets.show', $ticket) }}">{{ $ticket->subject }}</a></td>
            <td class="num">{{ (int) round($ticket->confidence * 100) }}%</td>
            <td class="num">{{ $ticket->asked_count }}</td>
            <td>@if ($ticket->isOpen())<span class="badge badge-warn">Open</span>@else<span class="badge badge-ok">Resolved</span>@endif</td>
            <td>@if ($ticket->escalated_from_assistant)<span class="badge badge-sky">Escalated from assistant</span>@endif</td>
        </tr>
    @empty
        <tr><td colspan="6" class="empty">No tickets here.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
@endsection
