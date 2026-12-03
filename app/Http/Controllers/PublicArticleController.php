<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\View\View;

class PublicArticleController extends Controller
{
    public function index(): View
    {
        $articles = Article::where('is_published', true)->orderBy('category')->orderBy('title')->get()->groupBy('category');

        return view('kb.index', compact('articles'));
    }

    public function show(string $slug): View
    {
        $article = Article::where('slug', $slug)->where('is_published', true)->firstOrFail();

        return view('kb.show', [
            'article' => $article,
            'paragraphs' => preg_split('/\R{2,}/u', trim($article->body), -1, PREG_SPLIT_NO_EMPTY),
        ]);
    }
}
