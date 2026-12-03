<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnswerCitation extends Model
{
    protected $fillable = ['chat_message_id', 'article_id', 'chunk_id', 'excerpt', 'score'];

    protected function casts(): array
    {
        return ['score' => 'float'];
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(ChatMessage::class, 'chat_message_id');
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }
}
