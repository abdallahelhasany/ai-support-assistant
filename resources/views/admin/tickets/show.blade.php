@extends('layouts.app')
@section('title', 'Ticket #'.$ticket->id)
@section('content')
<p class="crumbs"><a href="{{ route('admin.tickets.index') }}">Tickets</a> / #{{ $ticket->id }}</p>
<section class="card">
    <div class="row-between">
        <h1>{{ $ticket->subject }}</h1>
        <div>
            @if ($ticket->isOpen())<span class="badge badge-warn">Open</span>@else<span class="badge badge-ok">Resolved</span>@endif
            @if ($ticket->escalated_from_assistant)<span class="badge badge-sky">Escalated from assistant</span>@endif
        </div>
    </div>
    <p class="muted">Opened {{ $ticket->created_at->format('j M Y H:i') }}. Asked {{ $ticket->asked_count }} {{ \Illuminate\Support\Str::plural('time', $ticket->asked_count) }}.</p>
    <h2>Question</h2>
    <p>{{ $ticket->question }}</p>
    <h2>Why it was escalated</h2>
    <p><x-confidence :value="$ticket->confidence" /> The best match was below the {{ (int) round(config('assistant.confidence_threshold') * 100) }}% needed to answer, so the assistant did not guess.</p>
    @if ($ticket->session)<p><a href="{{ route('admin.conversations.show', $ticket->session) }}">Open the conversation</a></p>@endif
</section>
<section class="card table-card">
    <h2 class="pad">Attempted retrieval</h2>
    <table>
        <thead><tr><th>Article</th><th class="num">Score</th></tr></thead>
        <tbody>
        @forelse ($ticket->retrieval ?? [] as $hit)
            <tr><td><a href="{{ route('admin.articles.show', $hit['article_id']) }}">{{ $hit['article_title'] }}</a></td><td class="num">{{ (int) round($hit['score'] * 100) }}%</td></tr>
        @empty
            <tr><td colspan="2" class="empty">Nothing in the knowledge base matched at all.</td></tr>
        @endforelse
        </tbody>
    </table>
</section>
<section class="card">
    @if ($ticket->isOpen())
        <h2>Resolve</h2>
        <form method="post" action="{{ route('admin.tickets.resolve', $ticket) }}" class="stack">
            @csrf
            <div><label class="label" for="resolution_note">Resolution note</label><textarea id="resolution_note" name="resolution_note" rows="3">{{ old('resolution_note') }}</textarea>@error('resolution_note')<p class="field-error">{{ $message }}</p>@enderror</div>
            <div class="actions"><button class="btn" type="submit">Mark resolved</button></div>
        </form>
    @else
        <h2>Resolved</h2>
        <p class="muted">By {{ $ticket->resolver?->name ?? 'unknown' }} on {{ $ticket->resolved_at?->format('j M Y H:i') }}</p>
        <p>{{ $ticket->resolution_note ?: 'No note.' }}</p>
        <form method="post" action="{{ route('admin.tickets.reopen', $ticket) }}">@csrf<button class="btn btn-secondary" type="submit">Reopen</button></form>
    @endif
</section>
@endsection
