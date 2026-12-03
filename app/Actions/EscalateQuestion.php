<?php

namespace App\Actions;

use App\Models\ChatSession;
use App\Models\Ticket;
use App\Services\Knowledge\PassageHit;
use App\Support\Tokenizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Opens a support ticket for a question the knowledge base could not answer.
 * Asking the same question again while its ticket is open adds to that ticket
 * instead of creating a second one.
 */
class EscalateQuestion
{
    public function __construct(private readonly Tokenizer $tokenizer) {}

    /**
     * @param  list<PassageHit>  $hits
     * @return array{0: Ticket, 1: bool} the ticket and whether it was newly created
     */
    public function handle(ChatSession $session, string $question, array $hits, float $confidence): array
    {
        $hash = hash('sha256', $this->tokenizer->normalizeQuestion($question));

        return DB::transaction(function () use ($session, $question, $hits, $confidence, $hash) {
            $existing = Ticket::query()
                ->where('question_hash', $hash)
                ->where('status', Ticket::OPEN)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $existing->increment('asked_count');

                return [$existing->refresh(), false];
            }

            $ticket = Ticket::create([
                'subject' => Str::limit($question, 90),
                'question' => $question,
                'question_hash' => $hash,
                'status' => Ticket::OPEN,
                'escalated_from_assistant' => true,
                'confidence' => round($confidence, 4),
                'retrieval' => array_values(array_map(fn (PassageHit $hit) => $hit->toLog(), array_filter($hits, fn (PassageHit $hit) => $hit->score > 0))),
                'asked_count' => 1,
                'chat_session_id' => $session->id,
            ]);

            return [$ticket, true];
        });
    }
}
