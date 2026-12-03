<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Reports\KnowledgeReport;
use Illuminate\View\View;

class UnansweredController extends Controller
{
    public function __invoke(KnowledgeReport $report): View
    {
        return view('admin.unanswered', ['questions' => $report->unansweredQuestions()]);
    }
}
