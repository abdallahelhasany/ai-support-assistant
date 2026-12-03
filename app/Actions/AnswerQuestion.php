<?php

namespace App\Actions;

use App\Contracts\ChatDriver;
use App\Models\AnswerCitation;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Services\Knowledge\PassageHit;
use App\Services\Knowledge\Retriever;
use Illuminate\Support\Facades\DB;

/**
 * Answers one question from retrieved passages only. Below the confidence
 * threshold nothing is generated: the assistant says it does not know and
 * escalates to a ticket instead of guessing.
 */
class AnswerQuestion
{
    public function __construct(
        private readonly Retriever $retriever,
        private readonly ChatDriver $chat,
        private readonly EscalateQuestion $escalate,
    ) {}

    /**
     * @throws \App\Exceptions\DriverException when a model call fails, nothing is stored then
     */
    public function handle(ChatSession $session, string $question): ChatMessage
    {
        $question = trim($question);
        $threshold = (float) config('assistant.confidence_threshold');

        $hits = $this->retriever->search($question, (int) config('assistant.retrieval_top_k'));
        $confidence = $hits === [] ? 0.0 : max(0.0, $hits[0]->score);

        if ($confidence >= $threshold) {
            $context = array_slice(
                array_values(array_filter($hits, fn (PassageHit $h) => $h->score >= $threshold)),
                0,
                (int) config('assistant.context_passages'),
            );
            $answer = $this->chat->answer($question, $context);

            return $this->storeAnswer($session, $question, $answer, $confidence, $hits, $context);
        }

        return $this->storeEscalation($session, $question, $confidence, $hits, $threshold);
    }

    /**
     * @param  list<PassageHit>  $hits
     * @param  list<PassageHit>  $context
     */
    private function storeAnswer(ChatSession $session, string $question, string $answer, float $confidence, array $hits, array $context): ChatMessage
    {
        return DB::transaction(function () use ($session, $question, $answer, $confidence, $hits, $context) {
            $asked = $this->storeQuestion($session, $question);
            $reply = $session->messages()->create([
                'role' => ChatMessage::ROLE_ASSISTANT,
                'body' => $answer,
                'reply_to_id' => $asked->id,
                'confidence' => round($confidence, 4),
                'outcome' => ChatMessage::OUTCOME_ANSWERED,
                'retrieval' => $this->log($hits),
                'answered_with' => $this->chat->label(),
            ]);

            $cited = [];
            foreach ($context as $hit) {
                if (isset($cited[$hit->articleId])) {
                    continue;
                }
                $cited[$hit->articleId] = true;
                AnswerCitation::create([
                    'chat_message_id' => $reply->id,
                    'article_id' => $hit->articleId,
                    'chunk_id' => $hit->chunkId,
                    'excerpt' => $hit->content,
                    'score' => round($hit->score, 4),
                ]);
            }

            return $reply->load('citations.article');
        });
    }

    /**
     * @param  list<PassageHit>  $hits
     */
    private function storeEscalation(ChatSession $session, string $question, float $confidence, array $hits, float $threshold): ChatMessage
    {
        return DB::transaction(function () use ($session, $question, $confidence, $hits, $threshold) {
            $asked = $this->storeQuestion($session, $question);
            [$ticket, $created] = $this->escalate->handle($session, $question, $hits, $confidence);

            $percent = (int) round($confidence * 100);
            $needed = (int) round($threshold * 100);
            $body = $created
                ? "I could not find this in the knowledge base, so I have not guessed. My best match was {$percent}% confident and I need at least {$needed}% to answer. I opened support ticket #{$ticket->id} with your question, and an agent will follow up."
                : "I still cannot answer this from the knowledge base ({$percent}% confidence, {$needed}% needed). It is already open as support ticket #{$ticket->id}, and I added your question to it.";

            return $session->messages()->create([
                'role' => ChatMessage::ROLE_ASSISTANT,
                'body' => $body,
                'reply_to_id' => $asked->id,
                'confidence' => round($confidence, 4),
                'outcome' => ChatMessage::OUTCOME_ESCALATED,
                'ticket_id' => $ticket->id,
                'retrieval' => $this->log($hits),
                'answered_with' => $this->chat->label(),
            ]);
        });
    }

    private function storeQuestion(ChatSession $session, string $question): ChatMessage
    {
        return $session->messages()->create([
            'role' => ChatMessage::ROLE_USER,
            'body' => $question,
        ]);
    }

    /**
     * Passages worth recording: the ones that shared at least one term with the question.
     *
     * @param  list<PassageHit>  $hits
     * @return list<array{article_id:int, article_title:string, chunk_id:int, score:float}>
     */
    private function log(array $hits): array
    {
        return array_values(array_map(
            fn (PassageHit $h) => $h->toLog(),
            array_filter($hits, fn (PassageHit $h) => $h->score > 0),
        ));
    }
}
