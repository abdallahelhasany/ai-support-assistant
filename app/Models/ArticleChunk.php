<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArticleChunk extends Model
{
    protected $fillable = ['article_id', 'position', 'content', 'embedding', 'embedding_model'];

    protected function casts(): array
    {
        return ['embedding' => 'array'];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }
}
