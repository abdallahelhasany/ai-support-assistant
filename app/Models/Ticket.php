<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ticket extends Model
{
    public const OPEN = 'open';

    public const RESOLVED = 'resolved';

    protected $fillable = [
        'subject', 'question', 'question_hash', 'status', 'escalated_from_assistant',
        'confidence', 'retrieval', 'asked_count', 'chat_session_id',
        'resolution_note', 'resolved_by', 'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'escalated_from_assistant' => 'boolean',
            'confidence' => 'float',
            'retrieval' => 'array',
            'resolved_at' => 'datetime',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(ChatSession::class, 'chat_session_id');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function isOpen(): bool
    {
        return $this->status === self::OPEN;
    }
}
