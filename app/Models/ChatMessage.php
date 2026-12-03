<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChatMessage extends Model
{
    public const ROLE_USER = 'user';

    public const ROLE_ASSISTANT = 'assistant';

    public const OUTCOME_ANSWERED = 'answered';

    public const OUTCOME_ESCALATED = 'escalated';

    protected $fillable = [
        'chat_session_id', 'role', 'body', 'reply_to_id', 'confidence',
        'outcome', 'ticket_id', 'retrieval', 'answered_with',
    ];

    protected function casts(): array
    {
        return ['confidence' => 'float', 'retrieval' => 'array'];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(ChatSession::class, 'chat_session_id');
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reply_to_id');
    }

    public function citations(): HasMany
    {
        return $this->hasMany(AnswerCitation::class)->orderByDesc('score');
    }
}
