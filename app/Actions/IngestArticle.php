<?php

namespace App\Actions;

use App\Contracts\EmbeddingDriver;
use App\Models\Article;
use App\Services\Knowledge\Chunker;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Saves an article and rebuilds its index: the body is chunked, every chunk is
 * embedded, and the old chunks are replaced in one transaction. Embedding
 * happens before the transaction so a slow model call never holds a lock.
 */
class IngestArticle
{
    public function __construct(
        private readonly Chunker $chunker,
        private readonly EmbeddingDriver $embeddings,
    ) {}

    /**
     * @param  array{title:string, category:string, body:string, is_published?:bool}  $data
     */
    public function handle(array $data, ?Article $article = null): Article
    {
        $title = $data['title'];
        $body = $data['body'];
        $vectors = $this->embedChunks($title, $this->chunker->split($body, (int) config('assistant.chunk_size')));

        return DB::transaction(function () use ($data, $article, $vectors) {
            $article ??= new Article(['slug' => $this->uniqueSlug($data['title'])]);
            $article->fill([
                'title' => $data['title'],
                'category' => $data['category'],
                'body' => $data['body'],
                'is_published' => $data['is_published'] ?? true,
            ])->save();

            $this->replaceChunks($article, $vectors);

            return $article;
        });
    }

    /**
     * Rebuild the index of an existing article, for example after switching
     * the embedding driver.
     */
    public function reindex(Article $article): int
    {
        $vectors = $this->embedChunks($article->title, $this->chunker->split($article->body, (int) config('assistant.chunk_size')));

        DB::transaction(fn () => $this->replaceChunks($article, $vectors));

        return count($vectors);
    }

    /**
     * @param  list<string>  $chunks
     * @return list<array{content:string, embedding:list<float>}>
     */
    private function embedChunks(string $title, array $chunks): array
    {
        if ($chunks === []) {
            return [];
        }

        $vectors = $this->embeddings->embed(array_map(fn (string $c) => $title."\n".$c, $chunks));

        return array_map(fn (string $content, array $embedding) => compact('content', 'embedding'), $chunks, $vectors);
    }

    /**
     * @param  list<array{content:string, embedding:list<float>}>  $vectors
     */
    private function replaceChunks(Article $article, array $vectors): void
    {
        $article->chunks()->delete();

        foreach ($vectors as $position => $vector) {
            $article->chunks()->create([
                'position' => $position,
                'content' => $vector['content'],
                'embedding' => $vector['embedding'],
                'embedding_model' => $this->embeddings->identifier(),
            ]);
        }
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'article';
        $slug = $base;
        $n = 2;
        while (Article::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }
}
