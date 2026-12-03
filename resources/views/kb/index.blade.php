@extends('layouts.app')
@section('title', 'Knowledge base')
@section('content')
<div class="page-head"><h1>Knowledge base</h1><p class="muted">Every article the assistant can answer from.</p></div>
@forelse ($articles as $category => $items)
    <section class="card">
        <h2>{{ $category }}</h2>
        <ul class="plain-list">
            @foreach ($items as $article)
                <li><a href="{{ route('kb.show', $article->slug) }}">{{ $article->title }}</a></li>
            @endforeach
        </ul>
    </section>
@empty
    <div class="card empty">No articles are published yet.</div>
@endforelse
@endsection
