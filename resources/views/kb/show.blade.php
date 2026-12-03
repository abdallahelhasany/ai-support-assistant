@extends('layouts.app')
@section('title', $article->title)
@section('content')
<p class="crumbs"><a href="{{ route('kb.index') }}">Knowledge base</a> / {{ $article->category }}</p>
<article class="card prose">
    <h1>{{ $article->title }}</h1>
    <p class="muted">Updated {{ $article->updated_at->format('j M Y') }}</p>
    @foreach ($paragraphs as $paragraph)
        <p>{{ $paragraph }}</p>
    @endforeach
</article>
<p><a class="btn btn-secondary" href="{{ route('assistant') }}">Ask the assistant</a></p>
@endsection
