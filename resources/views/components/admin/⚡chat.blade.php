<?php

use App\Models\ChatBan;
use App\Models\ChatMessage;
use App\Models\ChatSchedule;
use App\Models\Setting;
use App\Services\ChatService;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;

new class extends Component
{
    public array $messages = [];
    public bool $killswitch = false;
    public string $banReason = '';
    public ?int $banMessageId = null;
    public array $banTargets = []; // [ip_hash, session_hash] from selected message
    public array $schedules = [];

    // chat schedule form
    public ?int $editScheduleId = null;
    public int $cs_day = 7;
    public string $cs_open = '18:00';
    public string $cs_close = '04:00';
    public bool $cs_active = true;

    public function mount(): void
    {
        $this->killswitch = (bool) Setting::get('chat_killswitch', false);
        $this->loadMessages();
        $this->loadSchedules();
    }

    private function loadMessages(): void
    {
        $this->messages = ChatMessage::with('user:id,name,role')
            ->latest()->limit(80)->get()
            ->map(fn (ChatMessage $m) => [
                'id' => $m->id,
                'name' => $m->displayName(),
                'name_detail' => $m->user?->name ?? $m->guest_nickname,
                'user' => $m->user?->name,
                'body' => $m->body,
                'type' => $m->type,
                'pinned' => (bool) $m->is_pinned,
                'time' => $m->created_at?->format('H:i:s'),
                'ip_hash' => $m->ip_hash ? substr($m->ip_hash, 0, 8).'…' : null,
                'session_hash' => $m->session_hash ? substr($m->session_hash, 0, 8).'…' : null,
                'ip_full' => $m->ip_hash,
                'session_full' => $m->session_hash,
            ])->all();
    }

    private function loadSchedules(): void
    {
        $this->schedules = ChatSchedule::orderBy('day_of_week')->get()
            ->map(fn ($s) => [
                'id' => $s->id,
                'day' => $s->day_of_week === 7 ? 'Every day' : ucfirst(\Carbon\Carbon::create()->startOfWeek(\Carbon\Carbon::SUNDAY)->addDays((int) $s->day_of_week)->format('l')),
                'open' => substr((string) $s->open_time, 0, 5),
                'close' => substr((string) $s->close_time, 0, 5),
                'active' => (bool) $s->is_active,
            ])->all();
    }

    public function refreshMessages(): void
    {
        $this->loadMessages();
    }

    public function deleteMessage(int $id): void
    {
        $m = ChatMessage::find($id);
        if ($m) {
            app(ChatService::class)->delete($m);
            $this->loadMessages();
        }
    }

    public function togglePin(int $id): void
    {
        $m = ChatMessage::find($id);
        if ($m) {
            app(ChatService::class)->pin($m, ! $m->is_pinned);
            $this->loadMessages();
        }
    }

    public function prepareBan(int $id): void
    {
        $m = ChatMessage::findOrFail($id);
        $this->banMessageId = $id;
        $this->banTargets = array_filter([$m->ip_hash, $m->session_hash]);
    }

    public function confirmBan(): void
    {
        $this->validate(['banReason' => 'nullable|string|max:255']);
        $m = ChatMessage::findOrFail($this->banMessageId);
        app(ChatService::class)->ban($m->ip_hash, $m->session_hash, $this->banReason ?: 'moderator action');
        $this->banMessageId = null;
        $this->banTargets = [];
        $this->banReason = '';
        session()->flash('ban_done', true);
    }

    public function toggleKillswitch(): void
    {
        $this->killswitch = ! $this->killswitch;
        Setting::put('chat_killswitch', $this->killswitch, 'stream');
        session()->flash('killswitch_done', $this->killswitch);
    }

    // Chat schedule CRUD
    public function editSchedule(int $id): void
    {
        $s = ChatSchedule::findOrFail($id);
        $this->editScheduleId = $s->id;
        $this->cs_day = (int) $s->day_of_week;
        $this->cs_open = substr((string) $s->open_time, 0, 5);
        $this->cs_close = substr((string) $s->close_time, 0, 5);
        $this->cs_active = (bool) $s->is_active;
    }

    public function saveSchedule(): void
    {
        $this->validate([
            'cs_day' => 'required|integer|min:0|max:7',
            'cs_open' => 'required|date_format:H:i',
            'cs_close' => 'required|date_format:H:i',
        ]);
        $data = [
            'day_of_week' => $this->cs_day,
            'open_time' => $this->cs_open.':00',
            'close_time' => $this->cs_close.':00',
            'is_active' => $this->cs_active,
        ];
        if ($this->editScheduleId) {
            ChatSchedule::findOrFail($this->editScheduleId)->update($data);
        } else {
            ChatSchedule::create($data);
        }
        $this->editScheduleId = null;
        $this->loadSchedules();
    }

    public function deleteSchedule(int $id): void
    {
        ChatSchedule::find($id)?->delete();
        $this->loadSchedules();
    }

    public function postAnnouncement(): void
    {
        $this->validate(['announcement' => 'required|string|max:500']);
        $m = ChatMessage::create([
            'user_id' => auth()->id(),
            'body' => $this->announcement,
            'type' => ChatMessage::TYPE_SYSTEM,
            'is_pinned' => true,
        ]);
        broadcast(new \App\Events\ChatMessageSent($m));
        $this->announcement = '';
        $this->loadMessages();
    }

    public string $announcement = '';
};
?>

<div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="font-display text-3xl font-black text-white">Chat Moderation</h1>
            <p class="mt-1 text-sm text-zinc-500">Live feed updates automatically. Killswitch overrides everything.</p>
        </div>
        <button wire:click="toggleKillswitch" class="{{ $killswitch ? 'btn-danger' : 'btn-ghost' }}">
            {{ $killswitch ? '☠ Chat KILLED — click to reopen' : 'Killswitch: off' }}
        </button>
    </div>

    @if (session('killswitch_done') !== null)
        <div class="mt-3 rounded-lg border {{ session('killswitch_done') ? 'border-red-500/40 bg-red-500/10 text-red-300' : 'border-emerald-500/40 bg-emerald-500/10 text-emerald-300' }} px-4 py-2 text-sm">
            Killswitch {{ session('killswitch_done') ? 'ENGAGED — chat is closed for everyone' : 'disengaged' }}.
        </div>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        {{-- Live feed --}}
        <div class="card overflow-hidden lg:col-span-2" wire:poll.5s="refreshMessages">
            <div class="border-b border-ink-700 px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-zinc-500">Live messages</div>
            <div class="max-h-[32rem] space-y-1.5 overflow-y-auto p-3">
                @forelse (array_reverse($messages) as $m)
                    <div class="flex items-start gap-2 rounded-lg px-2 py-1.5 text-sm hover:bg-ink-850 {{ $m['pinned'] ? 'bg-pulse-500/5' : '' }}">
                        <div class="min-w-0 flex-1">
                            <span class="font-semibold {{ $m['type'] === 'track_request' ? 'text-pulse-400' : 'text-neon-300' }}">{{ $m['name'] }}</span>
                            @if ($m['user'])<span class="badge ml-1 bg-ink-700 text-zinc-500">{{ $m['user'] }}</span>@endif
                            @if ($m['pinned'])<span class="badge ml-1 bg-pulse-500/20 text-pulse-400">pinned</span>@endif
                            <span class="ml-1 break-words text-zinc-300">{{ $m['body'] }}</span>
                            <div class="mt-0.5 text-[10px] text-zinc-600">{{ $m['time'] }} · ip:{{ $m['ip_hash'] ?? '—' }} sess:{{ $m['session_hash'] ?? '—' }}</div>
                        </div>
                        <div class="flex shrink-0 flex-col gap-1">
                            <button wire:click="togglePin({{ $m['id'] }})" class="text-[11px] {{ $m['pinned'] ? 'text-pulse-400' : 'text-zinc-500' }} hover:underline">{{ $m['pinned'] ? 'Unpin' : 'Pin' }}</button>
                            <button wire:click="prepareBan({{ $m['id'] }})" class="text-[11px] text-amber-400 hover:underline">Ban</button>
                            <button wire:click="deleteMessage({{ $m['id'] }})" wire:confirm="Delete this message?" class="text-[11px] text-red-400 hover:underline">Delete</button>
                        </div>
                    </div>
                @empty
                    <div class="py-8 text-center text-sm text-zinc-600">No messages yet.</div>
                @endforelse
            </div>
        </div>

        <div class="space-y-6">
            {{-- Announcement --}}
            <div class="card p-4">
                <h3 class="text-sm font-bold text-white">Pinned Announcement</h3>
                <form wire:submit="postAnnouncement" class="mt-2 flex gap-2">
                    <input wire:model="announcement" placeholder="Post a pinned system message…" maxlength="500" class="input !py-1.5 text-sm" />
                    <button class="btn-primary !px-3 !py-1.5 text-xs">Pin</button>
                </form>
                @error('announcement') <div class="mt-1 text-xs text-red-400">{{ $message }}</div> @enderror
            </div>

            {{-- Ban modal inline --}}
            @if ($banMessageId)
                <div class="card border-amber-500/40 p-4">
                    <h3 class="text-sm font-bold text-amber-300">Ban sender?</h3>
                    <p class="mt-1 text-xs text-zinc-500">Targets: {{ count($banTargets) ? implode(', ', array_map(fn($t) => substr($t, 0, 12).'…', $banTargets)) : 'none' }}</p>
                    <input wire:model="banReason" placeholder="Reason (optional)" class="input mt-2 !py-1.5 text-sm" />
                    <div class="mt-2 flex gap-2">
                        <button wire:click="confirmBan" class="btn-danger !px-3 !py-1.5 text-xs">Confirm Ban</button>
                        <button wire:click="$set('banMessageId', null)" class="btn-ghost !px-3 !py-1.5 text-xs">Cancel</button>
                    </div>
                </div>
            @endif

            {{-- Chat schedules --}}
            <div class="card p-4">
                <h3 class="text-sm font-bold text-white">Chat Operating Hours</h3>
                <p class="mt-1 text-[11px] text-zinc-500">No rules = chat always open. "Every day" = day 7. Overnight windows supported.</p>
                <div class="mt-3 space-y-1.5">
                    @foreach ($schedules as $s)
                        <div class="flex items-center justify-between rounded-lg border border-ink-700 bg-ink-850 px-3 py-2 text-xs">
                            <span class="font-semibold text-zinc-300">{{ $s['day'] }} <span class="font-mono text-neon-300">{{ $s['open'] }}–{{ $s['close'] }}</span></span>
                            <span class="flex items-center gap-2">
                                <span class="badge {{ $s['active'] ? 'bg-emerald-500/15 text-emerald-400' : 'bg-zinc-700 text-zinc-500' }}">{{ $s['active'] ? 'on' : 'off' }}</span>
                                <button wire:click="editSchedule({{ $s['id'] }})" class="text-neon-400 hover:underline">Edit</button>
                                <button wire:click="deleteSchedule({{ $s['id'] }})" class="text-red-400 hover:underline">✕</button>
                            </span>
                        </div>
                    @endforeach
                </div>
                <form wire:submit="saveSchedule" class="mt-3 grid grid-cols-2 gap-2">
                    <select wire:model="cs_day" class="input !py-1.5 text-xs">
                        <option value="7">Every day</option>
                        @foreach (['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'] as $i => $name)
                            <option value="{{ $i }}">{{ $name }}</option>
                        @endforeach
                    </select>
                    <label class="flex items-center gap-1.5 text-xs text-zinc-400"><input type="checkbox" wire:model="cs_active" class="accent-neon-500" /> Active</label>
                    <input type="time" wire:model="cs_open" class="input !py-1.5 text-xs" />
                    <input type="time" wire:model="cs_close" class="input !py-1.5 text-xs" />
                    <button class="btn-primary col-span-2 !py-1.5 text-xs">{{ $editScheduleId ? 'Update' : 'Add rule' }}</button>
                </form>
            </div>
        </div>
    </div>
</div>
