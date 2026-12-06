<?php

use App\Models\ChatMessage;
use App\Models\User;
use App\Services\ChatService;
use Livewire\Component;

new class extends Component
{
    public array $messages = [];
    public array $pinned = [];
    public string $draft = '';
    public string $nickname = '';
    public bool $chatOpen = true;
    public ?string $closedReason = null;
    public bool $isAuthed = false;
    public string $userName = '';
    public bool $requestSent = false;

    private const EMOJIS = ['🔥', '💯', '🎵', '😎', '🙌', '🕺', '❤️', '😂', '👀', '🚀'];

    public function mount(ChatService $chat): void
    {
        $this->isAuthed = auth()->check();
        $this->userName = auth()->user()?->name ?? '';
        $this->nickname = session('chat_nickname', '');

        $status = $chat->canChat();
        $this->chatOpen = $status['open'];
        $this->closedReason = $status['reason'];

        $this->reload();
    }

    private function reload(): void
    {
        $chat = app(ChatService::class);
        $this->messages = $chat->recentMessages(150)->map(fn (ChatMessage $m) => $this->present($m))->all();
        $this->pinned = $chat->pinnedMessages()->map(fn (ChatMessage $m) => $this->present($m))->all();
    }

    private function present(ChatMessage $m): array
    {
        return [
            'id' => $m->id,
            'name' => $m->displayName(),
            'body' => $m->body,
            'type' => $m->type,
            'is_pinned' => (bool) $m->is_pinned,
            'time' => $m->created_at?->format('H:i'),
            'mine' => $m->session_hash === app(ChatService::class)->sessionHash(),
        ];
    }

    public function send(string $type = ChatMessage::TYPE_CHAT): void
    {
        $this->validate(['draft' => 'required|string|max:500'], ['draft.required' => 'Type a message first.']);

        try {
            $message = app(ChatService::class)->send(auth()->user(), $this->nickname, $this->draft, $type);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->addError('draft', collect($e->errors())->flatten()->first());

            return;
        }

        session(['chat_nickname' => $this->nickname]);
        $this->draft = '';
        $this->requestSent = false;
        $this->resetErrorBag('draft');
        $this->messages[] = $this->present($message);
        if (count($this->messages) > 300) {
            $this->messages = array_slice($this->messages, -300);
        }
    }

    public function requestTrack(): void
    {
        if ($this->requestSent) {
            return;
        }
        $this->draft = 'Track ID request';
        $this->send(ChatMessage::TYPE_TRACK_REQUEST);
        $this->requestSent = true;
    }

    public function receiveChatMessage(array $e): void
    {
        if (collect($this->messages)->contains('id', $e['id'])) {
            return;
        }
        $this->messages[] = [
            'id' => $e['id'],
            'name' => $e['name'],
            'body' => $e['body'],
            'type' => $e['type'] ?? 'chat',
            'is_pinned' => $e['is_pinned'] ?? false,
            'time' => now()->format('H:i'),
            'mine' => false,
        ];
        if (count($this->messages) > 300) {
            $this->messages = array_slice($this->messages, -300);
        }
    }

    public function removeChatMessage(int $id): void
    {
        $this->messages = collect($this->messages)->reject(fn ($m) => $m['id'] === $id)->values()->all();
    }

    public function insertEmoji(string $emoji): void
    {
        $this->draft .= $emoji;
    }
};
?>

<div
    x-data="{ emojiOpen: false, listeners: 0 }"
    x-init="
        window.Echo?.channel('chat')
            .listen('.chat.message', (e) => $wire.receiveChatMessage(e))
            .listen('.chat.deleted', (e) => $wire.removeChatMessage(e.id));
        const ping = () => fetch('/api/chat/ping', { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, Accept: 'application/json' } })
            .then(r => r.json()).then(d => { listeners = d.listeners; }).catch(() => {});
        ping(); setInterval(ping, 30000);
    "
    class=""
>
    @include('partials.page-header', [
        'title' => 'Chat Room & Streams',
        'subtitle' => 'Hang out with the family — requests and track IDs welcome.',
        'crumb' => 'Home > Chat Room & Streams',
    ])

    <div class="mx-auto flex h-[calc(100vh-26rem)] min-h-[30rem] max-w-7xl flex-col px-4 py-6 sm:px-6 lg:px-8">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="text-sm">
            @if ($chatOpen)
                <span class="font-semibold text-emerald-400">● Chat is open</span>
            @else
                <span class="font-semibold text-red-400">● Chat closed</span> <span class="text-zinc-500">— {{ $closedReason }}</span>
            @endif
        </div>
        <div class="flex items-center gap-2">
            <span class="badge bg-ink-800 text-zinc-400"><span class="h-1.5 w-1.5 rounded-full bg-neon-400"></span> <span x-text="listeners">0</span> listening</span>
            <button wire:click="requestTrack" @disabled(! $chatOpen || $requestSent) class="btn-ghost !py-1.5 text-xs" title="Ask the DJ to ID the current track">
                🎵 Request Track ID
            </button>
        </div>
    </div>

    {{-- Pinned announcements --}}
    @if (count($pinned))
        <div class="mb-4 space-y-1.5 rounded-xl border border-pulse-500/30 bg-pulse-500/5 px-4 py-3">
            @foreach ($pinned as $p)
                <div class="flex gap-2 text-sm">
                    <span class="text-pulse-400">📌</span>
                    <span class="font-semibold text-zinc-200">{{ $p['name'] }}:</span>
                    <span class="text-zinc-400">{{ $p['body'] }}</span>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Messages --}}
    <div class="card flex-1 overflow-y-auto p-4">
        <div class="space-y-1.5">
            @foreach ($messages as $m)
                <div class="msg-in flex gap-2 text-sm leading-snug" wire:key="chat-{{ $m['id'] }}">
                    <span class="w-24 shrink-0 truncate font-semibold {{ $m['type'] === 'track_request' ? 'text-pulse-400' : 'text-neon-300' }}" :title="'{{ $m['name'] }}'">{{ $m['name'] }}</span>
                    <span class="min-w-0 flex-1 break-words {{ $m['type'] === 'track_request' ? 'italic text-pulse-300' : ($m['type'] === 'system' ? 'text-zinc-500 italic' : 'text-zinc-300') }}">
                        {{ $m['body'] }}
                    </span>
                    <span class="shrink-0 text-[10px] text-zinc-600">{{ $m['time'] }}</span>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Composer --}}
    <div class="card mt-3 p-3">
        <form wire:submit="send" class="flex items-center gap-2">
            @unless ($isAuthed)
                <input wire:model="nickname" placeholder="Nickname" maxlength="24" class="input !w-36 !py-2 text-sm" />
            @endunless
            <div class="relative flex-1">
                <input wire:model="draft" placeholder="{{ $chatOpen ? 'Message the room…' : 'Chat is closed right now' }}" maxlength="500" @disabled(! $chatOpen) class="input !py-2 pr-10 text-sm" />
                <button type="button" @click="emojiOpen = !emojiOpen" class="absolute right-1.5 top-1/2 -translate-y-1/2 rounded p-1 text-zinc-500 hover:text-neon-300" title="Emoji">😊</button>
                <div x-show="emojiOpen" @click.outside="emojiOpen = false" class="absolute bottom-11 right-0 z-10 flex gap-1 rounded-lg border border-ink-600 bg-ink-900 p-2 shadow-xl" style="display:none">
                    @foreach (self::EMOJIS as $emoji)
                        <button type="button" wire:click="insertEmoji('{{ $emoji }}')" class="rounded px-1.5 py-1 text-lg hover:bg-ink-700">{{ $emoji }}</button>
                    @endforeach
                </div>
            </div>
            <button type="submit" @disabled(! $chatOpen) class="btn-primary !py-2">Send</button>
        </form>
        @error('draft') <div class="mt-1 text-xs text-red-400">{{ $message }}</div> @enderror
        @error('nickname') <div class="mt-1 text-xs text-red-400">{{ $message }}</div> @enderror
    </div>
    </div>
</div>
