<?php

namespace App\Services\Reports;

use App\Models\AnswerCitation;
use App\Models\Article;
use App\Models\ChatMessage;
use App\Models\Ticket;
use Illuminate\Support\Collection;

class KnowledgeReport
{
    /**
     * Escalated questions grouped by ticket: the gaps worth writing an article for.
     *
     * @return Collection<int, Ticket>
     */
    public function unansweredQuestions(): Collection
    {
        return Ticket::query()
            ->where('escalated_from_assistant', true)
            ->orderByDesc('asked_count')
            ->orderByDesc('updated_at')
            ->get();
    }

    /**
     * Questions an article actually answered, newest first.
     *
     * @return Collection<int, array{question:string, asked_at:\Illuminate\Support\Carbon, score:float}>
     */
    public function questionsAnsweredBy(Article $article, int $limit = 50): Collection
    {
        return AnswerCitation::query()
            ->where('article_id', $article->id)
            ->with('message.question')
            ->latest('id')
            ->limit($limit)
            ->get()
            ->map(fn (AnswerCitation $c) => [
                'question' => $c->message->question?->body ?? '',
                'asked_at' => $c->message->created_at,
                'score' => $c->score,
            ]);
    }

    /**
     * @return array<int,int> article id => number of answers that cited it
     */
    public function answerCounts(): array
    {
        return AnswerCitation::query()
            ->selectRaw('article_id, count(*) as total')
            ->groupBy('article_id')
            ->pluck('total', 'article_id')
            ->map(fn ($n) => (int) $n)
            ->all();
    }

    /**
     * @return array{answered:int, escalated:int, rate:?float, open_tickets:int}
     */
    public function summary(): array
    {
        $answered = ChatMessage::where('outcome', ChatMessage::OUTCOME_ANSWERED)->count();
        $escalated = ChatMessage::where('outcome', ChatMessage::OUTCOME_ESCALATED)->count();
        $total = $answered + $escalated;

        return [
            'answered' => $answered,
            'escalated' => $escalated,
            'rate' => $total > 0 ? round($answered / $total * 100, 1) : null,
            'open_tickets' => Ticket::where('status', Ticket::OPEN)->count(),
        ];
    }
}
