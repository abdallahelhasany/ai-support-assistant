@extends('layouts.app')
@section('title', 'Conversations')
@section('content')
<div class="page-head"><h1>Conversations</h1><p class="muted">One log per visitor session, newest first.</p></div>
<div class="card table-card">
<table>
    <thead><tr><th>Session</th><th>Started</th><th class="num">Questions</th><th class="num">Escalated</th></tr></thead>
    <tbody>
    @forelse ($sessions as $session)
        <tr>
            <td><a href="{{ route('admin.conversations.show', $session) }}">{{ \Illuminate\Support\Str::limit($session->uuid, 8, '') }}</a></td>
            <td>{{ $session->created_at->format('j M Y H:i') }}</td>
            <td class="num">{{ $session->questions_count }}</td>
            <td class="num">{{ $session->escalated_count }}</td>
        </tr>
    @empty
        <tr><td colspan="4" class="empty">No conversations yet.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
@endsection
