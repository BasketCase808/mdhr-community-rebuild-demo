<?php

use App\Models\ChatMessage;
use App\Services\ChatService;
use Livewire\Component;

new class extends Component
{
    public array $messages = [];
    public array $pinned = [];
    public string $draft = '';
    public string $nickname = '';
    public bool $open = false;
    public int $unread = 0;
    public bool $chatOpen = true;
    public ?string $closedReason = null;
    public bool $isAuthed = false;
    public string $userName = '';

    public function mount(ChatService $chat): void
    {
        $this->isAuthed = auth()->check();
        $this->userName = auth()->user()?->name ?? '';
        $this->nickname = session('chat_nickname', '');

        $status = $chat->canChat();
        $this->chatOpen = $status['open'];
        $this->closedReason = $status['reason'];

        $this->messages = $chat->recentMessages(60)
            ->map(fn (ChatMessage $m) => $this->present($m))->all();
        $this->pinned = $chat->pinnedMessages()
            ->map(fn (ChatMessage $m) => $this->present($m))->all();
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

    public function send(): void
    {
        $this->validate(['draft' => 'required|string|max:500'], ['draft.required' => 'Type a message first.']);

        try {
            $message = app(ChatService::class)->send(
                auth()->user(),
                $this->nickname,
                $this->draft,
            );
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->addError('draft', collect($e->errors())->flatten()->first());

            return;
        }

        session(['chat_nickname' => $this->nickname]);
        $this->draft = '';
        $this->resetErrorBag('draft');
        $this->messages[] = $this->present($message);
        if (count($this->messages) > 200) {
            $this->messages = array_slice($this->messages, -200);
        }
    }

    public function toggle(): void
    {
        $this->open = ! $this->open;
        if ($this->open) {
            $this->unread = 0;
        }
    }

    public function receiveChatMessage(array $e): void
    {
        if (collect($this->messages)->contains('id', $e['id'])) {
            // pinned flag may have changed
            $this->messages = collect($this->messages)->map(function ($m) use ($e) {
                if ($m['id'] === $e['id']) {
                    $m['is_pinned'] = $e['is_pinned'] ?? $m['is_pinned'];
                }

                return $m;
            })->values()->all();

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
        if (count($this->messages) > 200) {
            $this->messages = array_slice($this->messages, -200);
        }
        if (! $this->open && ($e['type'] ?? 'chat') === 'chat') {
            $this->unread++;
        }
    }

    public function removeChatMessage(int $id): void
    {
        $this->messages = collect($this->messages)->reject(fn ($m) => $m['id'] === $id)->values()->all();
    }
};
?>

<div
    x-data
    x-init="
        window.Echo?.channel('chat')
            .listen('.chat.message', (e) => $wire.receiveChatMessage(e))
            .listen('.chat.deleted', (e) => $wire.removeChatMessage(e.id));
    "
>
    {{-- Toggle button --}}
    <button
        @click="$wire.toggle()"
        class="fixed bottom-28 right-4 z-50 flex h-12 w-12 items-center justify-center rounded-full border border-ink-600 bg-ink-900/90 text-neon-300 shadow-lg backdrop-blur transition hover:border-neon-500 sm:bottom-24"
        title="Chat"
    >
        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.77 9.77 0 01-4-.8L3 20l1.3-3.9A7.96 7.96 0 013 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
        <span x-show="$wire.unread > 0" x-text="$wire.unread" class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-pulse-500 px-1 text-[10px] font-bold text-white"></span>
    </button>

    {{-- Drawer --}}
    <div
        x-show="$wire.open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="translate-x-full opacity-0"
        x-transition:enter-end="translate-x-0 opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="translate-x-0 opacity-100"
        x-transition:leave-end="translate-x-full opacity-0"
        class="fixed bottom-0 right-0 top-0 z-40 flex w-full max-w-sm flex-col border-l border-ink-700 bg-ink-950/95 backdrop-blur-md"
        style="display: none;"
    >
        <div class="flex items-center justify-between border-b border-ink-700 px-4 py-3">
            <div>
                <div class="font-display text-sm font-bold tracking-wider text-neon-400">LIVE CHAT</div>
                <div class="text-[11px] text-zinc-500">
                    @if ($chatOpen)
                        <span class="text-emerald-400">● open</span>
                    @else
                        <span class="text-red-400">● closed</span> — {{ $closedReason }}
                    @endif
                </div>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('chat') }}" wire:navigate class="btn-ghost !px-2.5 !py-1 text-[11px]">Full view</a>
                <button wire:click="toggle" class="btn-ghost !px-2 !py-1 text-xs">✕</button>
            </div>
        </div>

        {{-- Pinned --}}
        @if (count($pinned))
            <div class="space-y-1 border-b border-ink-700 bg-ink-900/60 px-4 py-2">
                @foreach ($pinned as $p)
                    <div class="flex gap-2 text-xs">
                        <span class="shrink-0 text-pulse-400">📌</span>
                        <span class="font-semibold text-zinc-300">{{ $p['name'] }}:</span>
                        <span class="truncate text-zinc-400">{{ $p['body'] }}</span>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- Messages --}}
        <div class="flex-1 space-y-1.5 overflow-y-auto px-4 py-3">
            @foreach ($messages as $m)
                <div class="msg-in flex gap-2 text-[13px] leading-snug" wire:key="msg-{{ $m['id'] }}">
                    <span class="shrink-0 font-semibold {{ $m['type'] === 'track_request' ? 'text-pulse-400' : 'text-neon-300' }}">{{ $m['name'] }}:</span>
                    <span class="min-w-0 flex-1 break-words {{ $m['type'] === 'track_request' ? 'italic text-pulse-300' : 'text-zinc-300' }}">
                        @if ($m['type'] === 'track_request') 🎵 @endif{{ $m['body'] }}
                    </span>
                    <span class="shrink-0 text-[10px] text-zinc-600">{{ $m['time'] }}</span>
                </div>
            @endforeach
        </div>

        {{-- Input --}}
        <div class="border-t border-ink-700 p-3">
            @if (! $isAuthed)
                <input wire:model="nickname" placeholder="Nickname" maxlength="24" class="input mb-2 !py-1.5 text-xs" />
            @endif
            <form wire:submit="send" class="flex gap-2">
                <input
                    wire:model="draft"
                    placeholder="{{ $chatOpen ? 'Say something…' : 'Chat is closed' }}"
                    maxlength="500"
                    @disabled(! $chatOpen)
                    class="input !py-2 text-sm"
                />
                <button type="submit" @disabled(! $chatOpen) class="btn-primary !px-3">➤</button>
            </form>
            @error('draft') <div class="mt-1 text-[11px] text-red-400">{{ $message }}</div> @enderror
        </div>
    </div>
</div>
