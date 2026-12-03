<?php

namespace App\Services\Knowledge;

use App\Support\Tokenizer;

/**
 * Splits an article body into passages of at most $maxChars characters,
 * keeping paragraphs together when they fit and breaking on sentences when not.
 */
class Chunker
{
    public function __construct(private readonly Tokenizer $tokenizer) {}

    /**
     * @return list<string>
     */
    public function split(string $body, int $maxChars): array
    {
        $maxChars = max(80, $maxChars);
        $paragraphs = preg_split('/\R{2,}/u', trim($body), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $units = [];
        foreach ($paragraphs as $paragraph) {
            $paragraph = trim(preg_replace('/\s+/u', ' ', $paragraph) ?? $paragraph);
            if ($paragraph === '') {
                continue;
            }
            if (mb_strlen($paragraph) <= $maxChars) {
                $units[] = $paragraph;

                continue;
            }
            foreach ($this->tokenizer->sentences($paragraph) as $sentence) {
                array_push($units, ...$this->hardWrap($sentence, $maxChars));
            }
        }

        $chunks = [];
        $current = '';
        foreach ($units as $unit) {
            if ($current !== '' && mb_strlen($current) + 1 + mb_strlen($unit) > $maxChars) {
                $chunks[] = $current;
                $current = '';
            }
            $current = $current === '' ? $unit : $current.' '.$unit;
        }
        if ($current !== '') {
            $chunks[] = $current;
        }

        return $chunks;
    }

    /**
     * @return list<string>
     */
    private function hardWrap(string $sentence, int $maxChars): array
    {
        if (mb_strlen($sentence) <= $maxChars) {
            return [$sentence];
        }

        return array_map('trim', explode("\n", wordwrap($sentence, $maxChars, "\n", true)));
    }
}
