@props(['message', 'admin' => false])
@if ($message->role === 'user')
    <div class="msg msg-user"><div class="bubble">{{ $message->body }}</div></div>
@else
    <div class="msg msg-assistant">
        <div class="bubble">
            <p class="answer">{{ $message->body }}</p>
            <div class="answer-meta">
                <x-confidence :value="$message->confidence" />
                @if ($message->outcome === 'escalated')
                    <span class="badge badge-danger">Not answered</span>
                @endif
            </div>
            @if ($message->citations->isNotEmpty())
                <div class="sources">
                    <p class="label">Sources</p>
                    <ul>
                        @foreach ($message->citations as $citation)
                            <li>
                                <a href="{{ route('kb.show', $citation->article->slug) }}">{{ $citation->article->title }}</a>
                                <span class="muted">{{ (int) round($citation->score * 100) }}% match</span>
                                <p class="excerpt">{{ \Illuminate\Support\Str::limit($citation->excerpt, 180) }}</p>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @if ($message->ticket)
                <p class="ticket-note">
                    @if ($admin)
                        <a href="{{ route('admin.tickets.show', $message->ticket) }}">Ticket #{{ $message->ticket->id }}</a>
                    @else
                        Ticket #{{ $message->ticket->id }}
                    @endif
                    <span class="badge badge-warn">Escalated from assistant</span>
                </p>
            @endif
        </div>
        @if ($message->answered_with)
            <p class="driver-note">{{ $message->answered_with }}</p>
        @endif
    </div>
@endif
