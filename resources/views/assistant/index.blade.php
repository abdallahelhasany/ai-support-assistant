@extends('layouts.app')
@section('title', 'Ask the assistant')
@section('content')
<div class="page-head">
    <h1>Ask Harbor Hosting support</h1>
    <p class="muted">Answers come only from the Harbor knowledge base. If it is not covered, the assistant says so and opens a ticket for an agent.</p>
</div>

<section class="card chat">
    @forelse ($messages as $message)
        <x-message :message="$message" />
    @empty
        <div class="empty">
            <p>Ask a question about accounts, billing, hosting or the API.</p>
            <p class="muted">For example: how do I connect a custom domain, or what is your refund policy.</p>
        </div>
    @endforelse

    <form method="post" action="{{ route('assistant.ask') }}" class="ask-form">
        @csrf
        <label for="question" class="label">Your question</label>
        <div class="ask-row">
            <input id="question" name="question" type="text" maxlength="500" value="{{ old('question') }}" placeholder="Type your question" required autofocus autocomplete="off">
            <button class="btn" type="submit">Ask</button>
        </div>
        @error('question') <p class="field-error">{{ $message }}</p> @enderror
    </form>
</section>

<div class="chat-foot">
    <p class="muted">Answer driver: {{ $driverLabel }}. Below {{ $threshold }}% retrieval confidence the assistant does not answer.</p>
    @if ($messages->isNotEmpty())
        <form method="post" action="{{ route('assistant.reset') }}">@csrf<button class="link-button" type="submit">Start a new conversation</button></form>
    @endif
</div>
@endsection
