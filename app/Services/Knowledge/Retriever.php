<?php

namespace App\Services\Knowledge;

use App\Contracts\EmbeddingDriver;
use App\Models\ArticleChunk;

/**
 * Embeds the question and ranks every indexed passage of published articles by
 * cosine similarity. Passages indexed with a different embedding model are
 * ignored, so a driver switch needs `php artisan kb:reindex`.
 * The scan is done in PHP, which suits a knowledge base of a few thousand
 * passages. Larger bases would move this behind a vector index.
 */
class Retriever
{
    public function __construct(private readonly EmbeddingDriver $embeddings) {}

    /**
     * @return list<PassageHit> best match first
     */
    public function search(string $question, int $limit): array
    {
        [$query] = $this->embeddings->embed([$question]);

        $hits = [];
        ArticleChunk::query()
            ->with('article:id,title,slug,is_published')
            ->where('embedding_model', $this->embeddings->identifier())
            ->whereHas('article', fn ($q) => $q->where('is_published', true))
            ->each(function (ArticleChunk $chunk) use ($query, &$hits) {
                $score = self::cosine($query, $chunk->embedding);
                $hits[] = new PassageHit(
                    $chunk->id, $chunk->article_id, $chunk->article->title,
                    $chunk->article->slug, $chunk->content, $score,
                );
            });

        usort($hits, fn (PassageHit $a, PassageHit $b) => [$b->score, $a->chunkId] <=> [$a->score, $b->chunkId]);

        return array_slice($hits, 0, $limit);
    }

    /**
     * @param  list<float>  $a
     * @param  list<float>  $b
     */
    public static function cosine(array $a, array $b): float
    {
        $dot = $normA = $normB = 0.0;
        foreach ($a as $i => $x) {
            $y = $b[$i] ?? 0.0;
            $dot += $x * $y;
            $normA += $x * $x;
            $normB += $y * $y;
        }

        return ($normA > 0 && $normB > 0) ? $dot / (sqrt($normA) * sqrt($normB)) : 0.0;
    }
}
