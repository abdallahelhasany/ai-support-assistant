@extends('layouts.app')
@section('title', 'Conversation')
@section('content')
<p class="crumbs"><a href="{{ route('admin.conversations.index') }}">Conversations</a> / {{ \Illuminate\Support\Str::limit($session->uuid, 8, '') }}</p>
<section class="card chat">
    @foreach ($messages as $message)
        <p class="muted stamp">{{ $message->created_at->format('j M Y H:i:s') }}</p>
        <x-message :message="$message" :admin="true" />
    @endforeach
</section>
@endsection
