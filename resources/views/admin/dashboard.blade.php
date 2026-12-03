@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<div class="page-head"><h1>Dashboard</h1><p class="muted">How the assistant is doing against the knowledge base.</p></div>
<div class="stats">
    <div class="card stat"><p class="stat-num">{{ $articles }}</p><p class="muted">Articles ({{ $chunks }} indexed passages)</p></div>
    <div class="card stat"><p class="stat-num">{{ $summary['answered'] }}</p><p class="muted">Questions answered</p></div>
    <div class="card stat"><p class="stat-num">{{ $summary['escalated'] }}</p><p class="muted">Escalated to tickets</p></div>
    <div class="card stat"><p class="stat-num">{{ $summary['rate'] === null ? 'n/a' : $summary['rate'].'%' }}</p><p class="muted">Answer rate</p></div>
    <div class="card stat"><p class="stat-num">{{ $summary['open_tickets'] }}</p><p class="muted">Open tickets</p></div>
    <div class="card stat"><p class="stat-num">{{ $sessions }}</p><p class="muted">Conversations</p></div>
</div>
<section class="card">
    <div class="row-between"><h2>Top gaps to write articles for</h2><a href="{{ route('admin.unanswered') }}">All unanswered questions</a></div>
    @forelse ($gaps as $ticket)
        <div class="gap-row">
            <a href="{{ route('admin.tickets.show', $ticket) }}">{{ $ticket->subject }}</a>
            <span class="muted">asked {{ $ticket->asked_count }} {{ \Illuminate\Support\Str::plural('time', $ticket->asked_count) }}, {{ (int) round($ticket->confidence * 100) }}% confidence</span>
        </div>
    @empty
        <p class="empty">No open gaps. Every question so far had an answer.</p>
    @endforelse
</section>
@endsection
