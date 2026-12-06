<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatMessage extends Model
{
    public const TYPE_CHAT = 'chat';
    public const TYPE_TRACK_REQUEST = 'track_request';
    public const TYPE_SYSTEM = 'system';

    protected $fillable = [
        'user_id', 'guest_nickname', 'session_hash', 'ip_hash',
        'body', 'type', 'is_pinned',
    ];

    protected function casts(): array
    {
        return ['is_pinned' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function displayName(): string
    {
        if ($this->user) {
            return $this->user->name;
        }
        if ($this->guest_nickname) {
            return $this->guest_nickname;
        }

        return 'Guest';
    }

    public function scopeRecent($query, int $limit = 100)
    {
        return $query->latest()->limit($limit)->get()->reverse()->values();
    }
}
