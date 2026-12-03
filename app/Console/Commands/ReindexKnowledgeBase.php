<?php

namespace App\Console\Commands;

use App\Actions\IngestArticle;
use App\Contracts\EmbeddingDriver;
use App\Exceptions\DriverException;
use App\Models\Article;
use Illuminate\Console\Command;

class ReindexKnowledgeBase extends Command
{
    protected $signature = 'kb:reindex';

    protected $description = 'Re-chunk and re-embed every article with the configured embedding driver';

    public function handle(IngestArticle $ingest, EmbeddingDriver $embeddings): int
    {
        $this->info('Embedding space: '.$embeddings->identifier());
        $chunks = 0;

        try {
            foreach (Article::orderBy('id')->get() as $article) {
                $count = $ingest->reindex($article);
                $chunks += $count;
                $this->line("  {$article->title}: {$count} chunks");
            }
        } catch (DriverException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Reindexed {$chunks} chunks.");

        return self::SUCCESS;
    }
}
