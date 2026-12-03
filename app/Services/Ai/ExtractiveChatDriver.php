<?php

namespace App\Services\Ai;

use App\Contracts\ChatDriver;
use App\Support\Tokenizer;

/**
 * Local, deterministic answer composer. It does not generate text: it picks the
 * sentences of the retrieved passages that share the most terms with the
 * question and joins them in their original order. Nothing is invented.
 */
class ExtractiveChatDriver implements ChatDriver
{
    private const MAX_SENTENCES = 3;

    public function __construct(private readonly Tokenizer $tokenizer) {}

    public function label(): string
    {
        return 'Local extractive composer (no language model)';
    }

    public function answer(string $question, array $passages): string
    {
        if ($passages === []) {
            return '';
        }

        $wanted = array_unique($this->tokenizer->terms($question));
        $candidates = [];
        $order = 0;

        foreach ($passages as $rank => $passage) {
            foreach ($this->tokenizer->sentences($passage->content) as $sentence) {
                $overlap = count(array_intersect($wanted, array_unique($this->tokenizer->terms($sentence))));
                $candidates[] = ['text' => $sentence, 'overlap' => $overlap, 'rank' => $rank, 'order' => $order++];
            }
        }

        $useful = array_filter($candidates, fn (array $c) => $c['overlap'] > 0);
        if ($useful === []) {
            return $this->tokenizer->sentences($passages[0]->content)[0] ?? $passages[0]->content;
        }

        usort($useful, fn (array $a, array $b) => [$b['overlap'], $a['rank'], $a['order']] <=> [$a['overlap'], $b['rank'], $b['order']]);
        $chosen = array_slice($useful, 0, self::MAX_SENTENCES);
        usort($chosen, fn (array $a, array $b) => $a['order'] <=> $b['order']);

        return implode(' ', array_unique(array_column($chosen, 'text')));
    }
}
