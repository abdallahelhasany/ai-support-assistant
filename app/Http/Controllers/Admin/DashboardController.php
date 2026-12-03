<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\ArticleChunk;
use App\Models\ChatSession;
use App\Services\Reports\KnowledgeReport;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(KnowledgeReport $report): View
    {
        return view('admin.dashboard', [
            'summary' => $report->summary(),
            'articles' => Article::count(),
            'chunks' => ArticleChunk::count(),
            'sessions' => ChatSession::count(),
            'gaps' => $report->unansweredQuestions()->where('status', 'open')->take(5),
        ]);
    }
}
