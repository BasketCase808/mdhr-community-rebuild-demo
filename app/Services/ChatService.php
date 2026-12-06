<?php

namespace App\Services;

use App\Events\ChatMessageDeleted;
use App\Events\ChatMessageSent;
use App\Events\TrackIdRequested;
use App\Models\ChatBan;
use App\Models\ChatMessage;
use App\Models\ChatSchedule;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class ChatService
{
    public function sessionHash(): string
    {
        return hash('sha256', session()->getId().config('app.key'));
    }

    public function ipHash(): ?string
    {
        return ChatBan::hashIp(request()->ip());
    }

    public function isBanned(): bool
    {
        return ChatBan::isBanned($this->ipHash(), $this->sessionHash());
    }

    public function canChat(): array
    {
        $streams = app(StreamManager::class);

        if (! $streams->chatEnabled()) {
            return ['open' => false, 'reason' => 'Chat is currently offline.'];
        }
        if (! ChatSchedule::isOpenNow()) {
            return ['open' => false, 'reason' => 'Chat is closed right now — check the schedule.'];
        }
        if ($this->isBanned()) {
            return ['open' => false, 'reason' => 'You are banned from chat.'];
        }

        return ['open' => true, 'reason' => null];
    }

    /**
     * @throws ValidationException
     */
    public function send(User $user, ?string $nickname, string $body, string $type = ChatMessage::TYPE_CHAT): ChatMessage
    {
        $status = $this->canChat();
        if (! $status['open']) {
            throw ValidationException::withMessages(['body' => $status['reason']]);
        }

        // Rate limit: 1 message per 1.5s per session, 30 per 5 min.
        $sessionKey = 'chat-flood:'.$this->sessionHash();
        if (RateLimiter::tooManyAttempts($sessionKey, 30)) {
            throw ValidationException::withMessages(['body' => 'You are sending messages too fast. Slow down.']);
        }
        RateLimiter::hit($sessionKey, 300);
        RateLimiter::hit('chat-second:'.$this->sessionHash(), 2);
        if (RateLimiter::tooManyAttempts('chat-second:'.$this->sessionHash(), 1)) {
            throw ValidationException::withMessages(['body' => 'Whoa — one message at a time.']);
        }

        $nickname = $user ? null : trim((string) $nickname);
        if (! $user && (! $nickname || mb_strlen($nickname) < 2 || mb_strlen($nickname) > 24)) {
            throw ValidationException::withMessages(['nickname' => 'Pick a nickname (2-24 characters).']);
        }

        $body = trim($body);
        if ($body === '' || mb_strlen($body) > 500) {
            throw ValidationException::withMessages(['body' => 'Message must be 1-500 characters.']);
        }

        if (preg_match('/(https?:\/\/|www\.)/i', $body)) {
            throw ValidationException::withMessages(['body' => 'Links are not allowed in chat.']);
        }

        $message = ChatMessage::create([
            'user_id' => $user?->id,
            'guest_nickname' => $nickname,
            'session_hash' => $this->sessionHash(),
            'ip_hash' => $this->ipHash(),
            'body' => $body,
            'type' => $type,
        ]);

        broadcast(new ChatMessageSent($message));

        if ($type === ChatMessage::TYPE_TRACK_REQUEST) {
            broadcast(new TrackIdRequested($message));
        }

        return $message;
    }

    public function delete(ChatMessage $message): void
    {
        $message->delete();
        broadcast(new ChatMessageDeleted($message->id));
    }

    public function pin(ChatMessage $message, bool $pin = true): void
    {
        $message->update(['is_pinned' => $pin]);
        broadcast(new ChatMessageSent($message->fresh()));
    }

    public function ban(?string $ipHash, ?string $sessionHash, ?string $reason = null, ?\DateTimeInterface $expiresAt = null): ChatBan
    {
        return ChatBan::create([
            'ip_hash' => $ipHash,
            'session_hash' => $sessionHash,
            'reason' => $reason,
            'expires_at' => $expiresAt,
        ]);
    }

    public function recentMessages(int $limit = 100): \Illuminate\Support\Collection
    {
        return ChatMessage::with('user:id,name,role')
            ->latest()->limit($limit)->get()->reverse()->values();
    }

    public function pinnedMessages(): \Illuminate\Support\Collection
    {
        return ChatMessage::with('user:id,name,role')->where('is_pinned', true)->latest()->limit(5)->get();
    }
}
