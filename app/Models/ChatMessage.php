<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatMessage extends Model
{
    protected $fillable = ['chat_session_id', 'role', 'content', 'sources'];

    protected $appends = ['time'];

    protected $casts = [
        'sources' => 'array',
    ];

    public function getTimeAttribute(): string
    {
        $timezone = config('app.timezone', 'Asia/Jakarta');

        return $this->created_at
            ? $this->created_at->timezone($timezone)->format('H:i')
            : now()->timezone($timezone)->format('H:i');
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(ChatSession::class, 'chat_session_id');
    }

    public function isUser(): bool
    {
        return $this->role === 'user';
    }

    public function isAssistant(): bool
    {
        return $this->role === 'assistant';
    }
}
