@extends('layouts.app')
@section('title', $article->title)
@section('content')
<div class="page-head row-between">
    <div><h1>{{ $article->title }}</h1><p class="muted">{{ $article->category }} · {{ $article->is_published ? 'Published' : 'Draft' }} · <a href="{{ route('kb.show', $article->slug) }}">public page</a></p></div>
    <div class="actions">
        @can('update', $article)<a class="btn btn-secondary" href="{{ route('admin.articles.edit', $article) }}">Edit</a>@endcan
        @can('delete', $article)
            <form method="post" action="{{ route('admin.articles.destroy', $article) }}" onsubmit="return confirm('Delete this article and its index?')">@csrf @method('delete')<button class="btn btn-danger" type="submit">Delete</button></form>
        @endcan
    </div>
</div>
<section class="card">
    <h2>Questions this article answered</h2>
    @forelse ($answered as $row)
        <div class="gap-row"><span>{{ $row['question'] }}</span><span class="muted">{{ (int) round($row['score'] * 100) }}% match · {{ $row['asked_at']->format('j M Y H:i') }}</span></div>
    @empty
        <p class="empty">No answer has cited this article yet.</p>
    @endforelse
</section>
<section class="card">
    <h2>Indexed passages ({{ $article->chunks->count() }})</h2>
    @foreach ($article->chunks as $chunk)
        <div class="passage"><span class="label">Passage {{ $chunk->position + 1 }}</span><p>{{ $chunk->content }}</p><p class="muted">{{ $chunk->embedding_model }}</p></div>
    @endforeach
</section>
@endsection
