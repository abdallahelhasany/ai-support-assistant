<?php

namespace App\Http\Controllers\Admin;

use App\Actions\IngestArticle;
use App\Exceptions\DriverException;
use App\Http\Controllers\Controller;
use App\Http\Requests\ArticleRequest;
use App\Models\Article;
use App\Services\Reports\KnowledgeReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ArticleController extends Controller
{
    public function index(KnowledgeReport $report): View
    {
        Gate::authorize('viewAny', Article::class);

        return view('admin.articles.index', [
            'articles' => Article::withCount('chunks')->orderBy('category')->orderBy('title')->get(),
            'answerCounts' => $report->answerCounts(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Article::class);

        return view('admin.articles.form', ['article' => new Article(['is_published' => true])]);
    }

    public function store(ArticleRequest $request, IngestArticle $ingest): RedirectResponse
    {
        try {
            $article = $ingest->handle($request->articleData());
        } catch (DriverException $e) {
            return back()->withInput()->withErrors(['body' => 'The article could not be indexed: '.$e->getMessage()]);
        }

        return redirect()->route('admin.articles.show', $article)->with('status', 'Article saved and indexed.');
    }

    public function show(Article $article, KnowledgeReport $report): View
    {
        Gate::authorize('view', $article);

        return view('admin.articles.show', [
            'article' => $article->load('chunks'),
            'answered' => $report->questionsAnsweredBy($article),
        ]);
    }

    public function edit(Article $article): View
    {
        Gate::authorize('update', $article);

        return view('admin.articles.form', compact('article'));
    }

    public function update(ArticleRequest $request, Article $article, IngestArticle $ingest): RedirectResponse
    {
        try {
            $ingest->handle($request->articleData(), $article);
        } catch (DriverException $e) {
            return back()->withInput()->withErrors(['body' => 'The article could not be indexed: '.$e->getMessage()]);
        }

        return redirect()->route('admin.articles.show', $article)->with('status', 'Article updated and re-indexed.');
    }

    public function destroy(Article $article): RedirectResponse
    {
        Gate::authorize('delete', $article);
        $article->delete();

        return redirect()->route('admin.articles.index')->with('status', 'Article deleted.');
    }
}
