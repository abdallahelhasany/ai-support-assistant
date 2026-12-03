<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatSession;
use Illuminate\View\View;

class ConversationController extends Controller
{
    public function index(): View
    {
        $sessions = ChatSession::query()
            ->withCount([
                'messages as questions_count' => fn ($q) => $q->where('role', 'user'),
                'messages as escalated_count' => fn ($q) => $q->where('outcome', 'escalated'),
            ])
            ->latest('id')
            ->limit(100)
            ->get();

        return view('admin.conversations.index', compact('sessions'));
    }

    public function show(ChatSession $session): View
    {
        return view('admin.conversations.show', [
            'session' => $session,
            'messages' => $session->messages()->with(['citations.article', 'ticket'])->get(),
        ]);
    }
}
