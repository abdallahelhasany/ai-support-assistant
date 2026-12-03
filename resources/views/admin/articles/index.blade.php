@extends('layouts.app')
@section('title', 'Articles')
@section('content')
<div class="page-head row-between">
    <div><h1>Articles</h1><p class="muted">The knowledge base, with how often each article was used in an answer.</p></div>
    @can('create', App\Models\Article::class)<a class="btn" href="{{ route('admin.articles.create') }}">New article</a>@endcan
</div>
<div class="card table-card">
<table>
    <thead><tr><th>Title</th><th>Category</th><th class="num">Passages</th><th class="num">Answers</th><th>Status</th></tr></thead>
    <tbody>
    @foreach ($articles as $article)
        <tr>
            <td><a href="{{ route('admin.articles.show', $article) }}">{{ $article->title }}</a></td>
            <td>{{ $article->category }}</td>
            <td class="num">{{ $article->chunks_count }}</td>
            <td class="num">{{ $answerCounts[$article->id] ?? 0 }}</td>
            <td>@if ($article->is_published)<span class="badge badge-ok">Published</span>@else<span class="badge badge-muted">Draft</span>@endif</td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>
@endsection
