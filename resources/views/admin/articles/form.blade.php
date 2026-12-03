@extends('layouts.app')
@section('title', $article->exists ? 'Edit article' : 'New article')
@section('content')
<div class="page-head"><h1>{{ $article->exists ? 'Edit article' : 'New article' }}</h1><p class="muted">Saving chunks the text and rebuilds the search index for this article.</p></div>
<form class="card stack" method="post" action="{{ $article->exists ? route('admin.articles.update', $article) : route('admin.articles.store') }}">
    @csrf
    @if ($article->exists) @method('put') @endif
    <div><label class="label" for="title">Title</label><input id="title" name="title" value="{{ old('title', $article->title) }}" required>@error('title')<p class="field-error">{{ $message }}</p>@enderror</div>
    <div><label class="label" for="category">Category</label><input id="category" name="category" value="{{ old('category', $article->category) }}" required>@error('category')<p class="field-error">{{ $message }}</p>@enderror</div>
    <div><label class="label" for="body">Body (separate paragraphs with a blank line)</label><textarea id="body" name="body" rows="14" required>{{ old('body', $article->body) }}</textarea>@error('body')<p class="field-error">{{ $message }}</p>@enderror</div>
    <label class="check"><input type="hidden" name="is_published" value="0"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $article->is_published))> Published, the assistant may answer from it</label>
    <div class="actions"><button class="btn" type="submit">Save article</button><a class="btn btn-quiet" href="{{ route('admin.articles.index') }}">Cancel</a></div>
</form>
@endsection
