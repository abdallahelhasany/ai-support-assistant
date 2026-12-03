<?php

namespace App\Support;

/**
 * Splits text into comparable terms and sentences. Used by the local embedding
 * driver, the extractive answer composer and the question normaliser.
 */
class Tokenizer
{
    private const STOP_WORDS = [
        'a', 'about', 'an', 'and', 'are', 'as', 'at', 'be', 'been', 'but', 'by', 'can', 'could',
        'did', 'do', 'does', 'for', 'from', 'had', 'has', 'have', 'how', 'i', 'if', 'in', 'into',
        'is', 'it', 'its', 'me', 'my', 'of', 'on', 'or', 'our', 'should', 'so', 'than', 'that',
        'the', 'their', 'them', 'then', 'there', 'these', 'they', 'this', 'to', 'us', 'was', 'we',
        'were', 'what', 'when', 'where', 'which', 'who', 'why', 'will', 'with', 'would', 'you',
        'your', 'please', 'tell', 'want', 'need', 'get', 'any', 'am',
    ];

    /**
     * Lowercased, stop-word free, lightly stemmed terms. Repeats are kept.
     *
     * @return list<string>
     */
    public function terms(string $text): array
    {
        preg_match_all('/[\p{L}\p{N}]+/u', mb_strtolower($text), $matches);

        $terms = [];
        foreach ($matches[0] as $word) {
            if (in_array($word, self::STOP_WORDS, true) || mb_strlen($word) < 2) {
                continue;
            }
            $terms[] = $this->stem($word);
        }

        return $terms;
    }

    /**
     * @return list<string>
     */
    public function sentences(string $text): array
    {
        $parts = preg_split('/(?<=[.!?])\s+|\R+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_filter(array_map('trim', $parts), fn (string $s) => $s !== ''));
    }

    /**
     * Canonical form of a question, used to recognise the same question asked again.
     */
    public function normalizeQuestion(string $question): string
    {
        $lower = mb_strtolower($question);
        $clean = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $lower) ?? $lower;

        return trim(preg_replace('/\s+/u', ' ', $clean) ?? $clean);
    }

    private function stem(string $word): string
    {
        if (! preg_match('/^[a-z]+$/', $word) || strlen($word) <= 4) {
            return $word;
        }

        foreach (['ies' => 'y', 'ing' => '', 'ed' => '', 'es' => '', 's' => ''] as $suffix => $replacement) {
            if (str_ends_with($word, $suffix) && strlen($word) - strlen($suffix) >= 3) {
                return substr($word, 0, -strlen($suffix)).$replacement;
            }
        }

        return $word;
    }
}
