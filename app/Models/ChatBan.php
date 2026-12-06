<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatBan extends Model
{
    protected $fillable = ['ip_hash', 'session_hash', 'reason', 'expires_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    public function isActive(): bool
    {
        return $this->expires_at === null || $this->expires_at->isFuture();
    }

    public static function hashIp(?string $ip): ?string
    {
        return $ip ? hash('sha256', $ip.config('app.key')) : null;
    }

    public static function isBanned(?string $ipHash, ?string $sessionHash): bool
    {
        return static::query()
            ->where(fn ($q) => $q->where('ip_hash', $ipHash)->orWhere('session_hash', $sessionHash))
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->exists();
    }
}
