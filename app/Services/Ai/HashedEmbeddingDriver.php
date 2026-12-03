<?php

namespace App\Services\Ai;

use App\Contracts\EmbeddingDriver;
use App\Support\Tokenizer;

/**
 * Local, deterministic embeddings: every term is hashed into a fixed-size
 * vector (the hashing trick) with sublinear term weights. It captures lexical
 * overlap only. It is not a language model and does not understand meaning.
 */
class HashedEmbeddingDriver implements EmbeddingDriver
{
    public function __construct(
        private readonly Tokenizer $tokenizer,
        private readonly int $dimensions = 1024,
    ) {}

    public function identifier(): string
    {
        return 'local-hash-v1-'.$this->dimensions;
    }

    public function embed(array $texts): array
    {
        return array_map(fn (string $text) => $this->vector($text), array_values($texts));
    }

    /**
     * @return list<float>
     */
    private function vector(string $text): array
    {
        $vector = array_fill(0, $this->dimensions, 0.0);

        foreach (array_count_values($this->tokenizer->terms($text)) as $term => $count) {
            $slot = crc32((string) $term) % $this->dimensions;
            $vector[$slot] += 1 + log($count);
        }

        $norm = sqrt(array_sum(array_map(fn (float $v) => $v * $v, $vector)));
        if ($norm > 0.0) {
            $vector = array_map(fn (float $v) => round($v / $norm, 6), $vector);
        }

        return $vector;
    }
}
