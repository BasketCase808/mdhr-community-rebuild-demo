<?php

use App\Models\ChatMessage;
use App\Models\DjProfile;
use App\Models\RecordedShow;
use App\Models\Schedule;
use Livewire\Component;

new class extends Component
{
    public array $stats = [];

    public function mount(): void
    {
        $this->stats = [
            'djs' => DjProfile::count(),
            'shows' => RecordedShow::count(),
            'schedule_entries' => Schedule::count(),
            'chat_messages_today' => ChatMessage::whereDate('created_at', today())->count(),
            'live_now' => Schedule::get()->filter->isLiveNow()->count(),
        ];
    }
};
?>

<div>
    @include('partials.page-header', [
        'title' => 'Admin Dashboard',
        'subtitle' => 'Move Da House control room.',
        'crumb' => 'Admin',
    ])

    <div class="mx-auto max-w-7xl px-4 pb-16 pt-8 sm:px-6 lg:px-8">

    <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        @foreach ([
            'Live shows now' => $stats['live_now'],
            'DJ profiles' => $stats['djs'],
            'Recorded shows' => $stats['shows'],
            'Schedule entries' => $stats['schedule_entries'],
            'Chat msgs today' => $stats['chat_messages_today'],
        ] as $label => $value)
            <div class="card p-4">
                <div class="font-display text-2xl font-bold text-neon-400">{{ $value }}</div>
                <div class="mt-1 text-xs uppercase tracking-wider text-zinc-500">{{ $label }}</div>
            </div>
        @endforeach
    </div>

    <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <a href="{{ route('admin.stream') }}" wire:navigate class="card group p-5 transition hover:border-neon-500/50">
            <div class="font-display font-bold text-white group-hover:text-neon-300">Stream & Broadcast Hub</div>
            <p class="mt-1 text-sm text-zinc-500">Source switching, Kick.com, AutoDJ, DJ mount credentials.</p>
        </a>
        <a href="{{ route('admin.schedules') }}" wire:navigate class="card group p-5 transition hover:border-neon-500/50">
            <div class="font-display font-bold text-white group-hover:text-neon-300">Schedule Manager</div>
            <p class="mt-1 text-sm text-zinc-500">Weekly timetable, one-off events, AutoDJ blocks.</p>
        </a>
        <a href="{{ route('admin.djs') }}" wire:navigate class="card group p-5 transition hover:border-neon-500/50">
            <div class="font-display font-bold text-white group-hover:text-neon-300">DJ Roster</div>
            <p class="mt-1 text-sm text-zinc-500">Profiles, avatars, genres, socials, stream credentials.</p>
        </a>
        <a href="{{ route('admin.recorded-shows') }}" wire:navigate class="card group p-5 transition hover:border-neon-500/50">
            <div class="font-display font-bold text-white group-hover:text-neon-300">Recorded Shows</div>
            <p class="mt-1 text-sm text-zinc-500">Chunked uploads, artwork, play/download analytics.</p>
        </a>
        <a href="{{ route('admin.chat') }}" wire:navigate class="card group p-5 transition hover:border-neon-500/50">
            <div class="font-display font-bold text-white group-hover:text-neon-300">Chat Moderation</div>
            <p class="mt-1 text-sm text-zinc-500">Live feed, deletes, bans, pins, killswitch, chat hours.</p>
        </a>
        <a href="{{ route('admin.settings') }}" wire:navigate class="card group p-5 transition hover:border-neon-500/50">
            <div class="font-display font-bold text-white group-hover:text-neon-300">Settings & Redirects</div>
            <p class="mt-1 text-sm text-zinc-500">Station defaults, visualizer, legacy 301 rules.</p>
        </a>
    </div>
    </div>
</div>
