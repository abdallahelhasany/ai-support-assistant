@extends('layouts.app')
@section('title', 'Unanswered questions')
@section('content')
<div class="page-head"><h1>Unanswered questions</h1><p class="muted">What people asked that the knowledge base could not answer, most asked first. Each row is a candidate article.</p></div>
<div class="card table-card">
<table>
    <thead><tr><th>Question</th><th class="num">Times asked</th><th class="num">Confidence</th><th>Last asked</th><th>Ticket</th></tr></thead>
    <tbody>
    @forelse ($questions as $ticket)
        <tr>
            <td>{{ $ticket->question }}</td>
            <td class="num">{{ $ticket->asked_count }}</td>
            <td class="num">{{ (int) round($ticket->confidence * 100) }}%</td>
            <td>{{ $ticket->updated_at->format('j M Y H:i') }}</td>
            <td><a href="{{ route('admin.tickets.show', $ticket) }}">#{{ $ticket->id }}</a> @if ($ticket->isOpen())<span class="badge badge-warn">Open</span>@else<span class="badge badge-ok">Resolved</span>@endif</td>
        </tr>
    @empty
        <tr><td colspan="5" class="empty">Nothing has been escalated yet.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
@endsection
