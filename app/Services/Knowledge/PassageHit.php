<?php

namespace App\Services\Knowledge;

final readonly class PassageHit
{
    public function __construct(
        public int $chunkId,
        public int $articleId,
        public string $articleTitle,
        public string $articleSlug,
        public string $content,
        public float $score,
    ) {}

    /**
     * @return array{article_id:int, article_title:string, chunk_id:int, score:float}
     */
    public function toLog(): array
    {
        return [
            'article_id' => $this->articleId,
            'article_title' => $this->articleTitle,
            'chunk_id' => $this->chunkId,
            'score' => round($this->score, 4),
        ];
    }
}
