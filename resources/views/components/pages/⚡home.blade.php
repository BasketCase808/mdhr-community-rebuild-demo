<?php

use App\Models\Schedule;
use App\Models\Setting;
use App\Services\NowPlayingService;
use Livewire\Component;

new class extends Component
{
    public array $payload = [];
    public array $upcoming = [];
    public array $status = ['enabled' => false, 'radio_online' => false, 'tv_online' => false];

    public function mount(NowPlayingService $nowPlaying): void
    {
        $this->payload = $nowPlaying->payload();
        $this->upcoming = $this->nextShows(6);
        $this->status = $this->statusBar();
    }

    private function statusBar(): array
    {
        $resolve = function (string $key, bool $autoOnline): bool {
            $override = Setting::get($key, 'auto');
            if ($override === 'online') {
                return true;
            }
            if ($override === 'offline') {
                return false;
            }

            return $autoOnline;
        };

        return [
            'enabled' => (bool) Setting::get('topbar_enabled', true),
            'radio_online' => $resolve('topbar_radio_status', (bool) ($this->payload['live_url'] ?? null)),
            'tv_online' => $resolve('topbar_tv_status', (bool) ($this->payload['kick'] ?? null)),
        ];
    }

    private function nextShows(int $limit): array
    {
        $tz = Schedule::stationTimezone();
        $now = \Illuminate\Support\Carbon::now($tz);
        $today = $now->copy()->startOfDay();

        $shows = Schedule::with('djProfile')
            ->whereNull('specific_date')
            ->orWhere('specific_date', '>=', $today->toDateString())
            ->get();

        return $shows
            ->map(function ($s) use ($today) {
                if ($s->specific_date) {
                    $date = $s->specific_date->copy();
                } else {
                    $date = $today->copy()->addDays(((int) $s->day_of_week - (int) $today->dayOfWeek + 7) % 7);
                }

                return ['schedule' => $s, 'date' => $date];
            })
            ->sortBy(fn ($i) => $i['date']->toDateString().' '.$i['schedule']->start_time)
            ->filter(fn ($i) => $i['date']->gte($today))
            ->take($limit)
            ->map(fn ($i) => [
                'title' => $i['schedule']->show_title,
                'dj' => $i['schedule']->djProfile?->stage_name,
                'slug' => $i['schedule']->djProfile?->slug,
                'day' => $i['date']->format('D M j'),
                'start' => substr((string) $i['schedule']->start_time, 0, 5),
                'end' => substr((string) $i['schedule']->end_time, 0, 5),
                'is_autodj' => (bool) $i['schedule']->is_autodj,
            ])
            ->values()
            ->all();
    }
};
?>

@php
    $navItems = [
        ['label' => 'HOME', 'sub' => 'Main Page', 'url' => route('home')],
        ['label' => 'CHAT ROOM & STREAMS', 'sub' => 'Live Chat + Feeds', 'url' => route('chat')],
        ['label' => 'ON DEMAND', 'sub' => 'Recorded Shows', 'url' => route('recorded-shows')],
        ['label' => 'DJ’S & SCHEDULE', 'sub' => 'Artists + Timetable', 'url' => route('schedules')],
        ['label' => 'SOCIAL & CONTACT', 'sub' => 'Connect With Us', 'url' => route('social')],
    ];

    $menuItems = [
        ['label' => 'Home', 'url' => route('home')],
        ['label' => 'Chat Room', 'url' => route('chat')],
        ['label' => 'On Demand', 'url' => route('recorded-shows')],
        ['label' => 'DJ’s & Schedule', 'url' => route('schedules')],
        ['label' => 'DJs', 'url' => route('djs')],
        ['label' => 'Social & Contact', 'url' => route('social')],
    ];

    $nowShow = $payload['schedule']['now'] ?? null;
    $artwork = $payload['meta']['artwork'] ?? null;
@endphp

<div
    x-data="{
        playing: false,
        volume: 0.85,
        listeners: {{ (int) ($payload['listeners'] ?? 0) }},
        ukTime: '',
        init() {
            window.addEventListener('mdh:state', (e) => {
                this.playing = e.detail.isPlaying;
                this.volume = e.detail.volume;
            });
            this.tickUk();
            setInterval(() => this.tickUk(), 1000);
            this.ping();
            setInterval(() => this.ping(), 60000);
        },
        tickUk() {
            this.ukTime = new Date().toLocaleTimeString('en-GB', { timeZone: 'Europe/London', hour12: false });
        },
        async ping() {
            try {
                const res = await fetch('/api/chat/ping', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                        Accept: 'application/json',
                    },
                });
                const data = await res.json();
                this.listeners = data.listeners;
            } catch (_) { /* offline */ }
        },
        togglePlay() {
            window.dispatchEvent(new CustomEvent('mdh:toggle'));
        },
        setVolume(e) {
            window.dispatchEvent(new CustomEvent('mdh:volume', { detail: parseFloat(e.target.value) }));
        },
    }"
>
    {{-- Thin station status bar --}}
    @if ($status['enabled'])
        <div class="flex items-center justify-center gap-5 bg-[#0a0a0a] px-4 py-1.5 text-[11px] font-semibold uppercase tracking-[0.25em] text-zinc-400">
            <span class="flex items-center gap-1.5">
                <span class="h-1.5 w-1.5 rounded-full {{ $status['radio_online'] ? 'bg-emerald-400' : 'bg-red-500' }}"></span>
                Radio {{ $status['radio_online'] ? 'Online' : 'Offline' }}
            </span>
            <span class="text-zinc-700">|</span>
            <span class="flex items-center gap-1.5">
                <span class="h-1.5 w-1.5 rounded-full {{ $status['tv_online'] ? 'bg-emerald-400' : 'bg-red-500' }}"></span>
                TV {{ $status['tv_online'] ? 'Online' : 'Offline' }}
            </span>
        </div>
    @endif

    {{-- Header: logo + primary nav on crimson gradient --}}
    <header class="bg-gradient-to-r from-[#5A0A04] to-[#B81D13] px-4 pb-8 pt-8 text-center">
        <img src="/img/mdhlogo.gif" alt="Move Da House" class="mx-auto h-28 w-auto sm:h-36" />

        <nav class="mx-auto mt-8 grid max-w-4xl grid-cols-2 gap-x-6 gap-y-5 sm:grid-cols-3 lg:grid-cols-5">
            @foreach ($navItems as $item)
                <a href="{{ $item['url'] }}" wire:navigate class="group">
                    <div class="font-display text-[13px] font-black uppercase leading-tight tracking-wider text-white transition group-hover:text-yellow-100 sm:text-sm">
                        {{ $item['label'] }}
                    </div>
                    <div class="mt-1 text-[10px] uppercase tracking-[0.2em] text-zinc-300/60 transition group-hover:text-zinc-200 sm:text-[11px]">
                        {{ $item['sub'] }}
                    </div>
                </a>
            @endforeach
        </nav>
    </header>

    {{-- Black banner --}}
    <div class="bg-black px-4 py-8">
        <img src="/img/mdhr-paralex-bannerspectrum_resized.webp" alt="MOVEDAHOUSE" class="mx-auto h-auto w-full max-w-5xl" />
    </div>

    {{-- Maroon breadcrumb bar --}}
    <div class="flex items-center justify-between bg-[#4A0803] px-5 py-2 text-[11px] font-semibold uppercase tracking-[0.2em] text-zinc-300 sm:px-8">
        <span>MoveDaHouse - Underground House Music Radio &amp; TV</span>
        <span class="text-zinc-400">Home &gt; Home</span>
    </div>

    {{-- Main body --}}
    <div class="bg-[#121212]">
        <div class="mx-auto grid max-w-6xl gap-8 px-4 py-8 sm:px-6 lg:grid-cols-[240px_1fr] lg:gap-10">
            {{-- Sidebar --}}
            <aside class="space-y-8">
                <div>
                    <h3 class="border-b-2 border-[#B81D13] pb-1 font-display text-sm font-black uppercase tracking-wider text-white">Main Menu</h3>
                    <ul class="mt-3 space-y-2">
                        @foreach ($menuItems as $item)
                            <li>
                                <a href="{{ $item['url'] }}" wire:navigate class="flex items-baseline gap-1.5 text-sm text-zinc-400 transition hover:text-white">
                                    <span class="font-bold text-[#ff4a3d]">&gt;</span>{{ $item['label'] }}
                                </a>
                            </li>
                        @endforeach
                        @auth
                            <li>
                                <a href="{{ route('profile') }}" wire:navigate class="flex items-baseline gap-1.5 text-sm text-zinc-400 transition hover:text-white">
                                    <span class="font-bold text-[#ff4a3d]">&gt;</span>My Account
                                </a>
                            </li>
                        @endauth
                    </ul>
                </div>

                <div>
                    <h3 class="border-b-2 border-[#B81D13] pb-1 font-display text-sm font-black uppercase tracking-wider text-white">Listen Links</h3>
                    <ul class="mt-3 space-y-2">
                        @if ($payload['live_url'] ?? null)
                            <li>
                                <a href="{{ $payload['live_url'] }}" target="_blank" rel="noopener" class="flex items-baseline gap-1.5 text-sm text-zinc-400 transition hover:text-white">
                                    <span class="font-bold text-[#ff4a3d]">&gt;</span>MoveDaHouse Radio (Live)
                                </a>
                            </li>
                        @endif
                        @if ($payload['kick'] ?? null)
                            <li>
                                <a href="{{ $payload['kick'] }}" target="_blank" rel="noopener" class="flex items-baseline gap-1.5 text-sm text-zinc-400 transition hover:text-white">
                                    <span class="font-bold text-[#ff4a3d]">&gt;</span>MoveDaHouse TV (Kick.com)
                                </a>
                            </li>
                        @endif
                        <li>
                            <a href="{{ route('chat') }}" wire:navigate class="flex items-baseline gap-1.5 text-sm text-zinc-400 transition hover:text-white">
                                <span class="font-bold text-[#ff4a3d]">&gt;</span>Chat Room &amp; Requests
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('recorded-shows') }}" wire:navigate class="flex items-baseline gap-1.5 text-sm text-zinc-400 transition hover:text-white">
                                <span class="font-bold text-[#ff4a3d]">&gt;</span>On Demand Archive
                            </a>
                        </li>
                    </ul>
                </div>
            </aside>

            {{-- Right column --}}
            <div class="min-w-0">
                <div class="flex flex-wrap items-end justify-between gap-2 border-b border-white/10 pb-3">
                    <h2 class="font-display text-2xl font-black uppercase tracking-wide text-white sm:text-3xl">MoveDaHouse Radio</h2>
                    <div class="text-right">
                        <div class="text-[10px] font-bold uppercase tracking-[0.3em] text-zinc-500">Station Time UK</div>
                        <div class="font-display text-lg font-bold tabular-nums text-[#ff5a4d]" x-text="ukTime || '{{ now()->setTimezone('Europe/London')->format('H:i:s') }}'">{{ now()->setTimezone('Europe/London')->format('H:i:s') }}</div>
                    </div>
                </div>

                {{-- Live player card --}}
                <div class="mt-5 rounded-md border-2 border-[#B81D13] bg-[#1b1b1b] p-4 shadow-[0_0_30px_rgba(184,29,19,0.15)] sm:p-5">
                    <div class="flex items-center gap-4">
                        <img
                            src="{{ $artwork ?: '/img/mdh-172x172.jpg' }}"
                            alt="Station artwork"
                            class="h-20 w-20 shrink-0 border border-black object-cover sm:h-24 sm:w-24"
                        />
                        <div class="min-w-0 flex-1">
                            <div class="text-[10px] font-bold uppercase tracking-[0.35em] text-[#ff5a4d]">Now Playing</div>
                            <div class="mt-0.5 truncate font-display text-lg font-bold text-white sm:text-xl">
                                {{ $nowShow['title'] ?? ($payload['meta']['title'] ?? 'Move Da House') }}
                            </div>
                            <div class="truncate text-xs uppercase tracking-[0.15em] text-zinc-400">
                                {{ $payload['meta']['artist'] ?? 'Live' }}
                                @if ($nowShow['dj'] ?? null)
                                    <span class="text-zinc-600">·</span> {{ $nowShow['dj'] }}
                                @endif
                            </div>
                        </div>
                        <div class="shrink-0 text-center">
                            <div class="text-[10px] font-bold uppercase tracking-[0.25em] text-zinc-500">Listeners</div>
                            <div class="font-display text-2xl font-black tabular-nums text-white" x-text="listeners">{{ $payload['listeners'] ?? 0 }}</div>
                        </div>
                    </div>

                    <div class="mt-4 flex items-center gap-3 border-t border-white/10 pt-4">
                        <button
                            @click="togglePlay()"
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#B81D13] text-white shadow-[0_0_18px_rgba(184,29,19,0.5)] transition hover:bg-[#d42a1e]"
                            :title="playing ? 'Pause' : 'Play'"
                        >
                            <svg x-show="!playing" class="ml-0.5 h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                            <svg x-show="playing" class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M6 5h4v14H6zM14 5h4v14h-4z"/></svg>
                        </button>
                        <span class="text-[10px] font-bold uppercase tracking-[0.25em] text-zinc-500">Vol</span>
                        <input
                            type="range" min="0" max="1" step="0.01"
                            :value="volume"
                            @input="setVolume($event)"
                            class="h-1.5 flex-1 cursor-pointer accent-[#B81D13]"
                        />
                    </div>
                </div>

                {{-- MoveDaHouse TV --}}
                <div class="mt-10">
                    <div class="flex items-center justify-between border-b border-white/10 pb-3">
                        <h2 class="font-display text-2xl font-black uppercase tracking-wide text-white sm:text-3xl">MoveDaHouse TV</h2>
                        @if ($payload['kick'] ?? null)
                            <a href="{{ $payload['kick'] }}" target="_blank" rel="noopener" class="text-xs font-semibold uppercase tracking-widest text-[#ff5a4d] hover:underline">Watch on Kick ↗</a>
                        @endif
                    </div>

                    <div class="mt-4 overflow-hidden rounded-md border border-white/10 bg-black">
                        @if ($payload['kick'] ?? null)
                            <div class="relative aspect-video w-full">
                                <iframe
                                    src="{{ $payload['kick'] }}"
                                    class="absolute inset-0 h-full w-full"
                                    allowfullscreen
                                    allow="autoplay; fullscreen; picture-in-picture"
                                    style="border:0"
                                    loading="lazy"
                                    referrerpolicy="strict-origin-when-cross-origin"
                                ></iframe>
                            </div>
                        @else
                            <div class="flex aspect-video w-full flex-col items-center justify-center gap-2 text-center">
                                <div class="font-display text-lg font-bold uppercase tracking-widest text-zinc-500">Booth Cam Offline</div>
                                <p class="max-w-sm px-4 text-sm text-zinc-600">The Kick.com video stream isn't live right now. Check back during scheduled shows.</p>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- On Air schedule --}}
                <div class="mt-10">
                    <div class="flex items-center justify-between border-b border-white/10 pb-3">
                        <h2 class="font-display text-2xl font-black uppercase tracking-wide text-white sm:text-3xl">On Air Schedule</h2>
                        <a href="{{ route('schedules') }}" wire:navigate class="text-xs font-semibold uppercase tracking-widest text-[#ff5a4d] hover:underline">Full Schedule →</a>
                    </div>
                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        @forelse ($upcoming as $show)
                            <a href="{{ $show['slug'] ? route('djs.show', $show['slug']) : route('schedules') }}" wire:navigate class="group flex items-center gap-3 rounded-md border border-white/10 bg-[#1b1b1b] px-4 py-3 transition hover:border-[#B81D13]">
                                <div class="flex h-11 w-14 shrink-0 flex-col items-center justify-center rounded border border-white/10 bg-black">
                                    <span class="text-[9px] font-bold uppercase text-zinc-500">{{ $show['day'] }}</span>
                                    <span class="text-xs font-bold text-[#ff5a4d]">{{ $show['start'] }}</span>
                                </div>
                                <div class="min-w-0">
                                    <div class="truncate text-sm font-semibold text-white group-hover:text-[#ff8a80]">{{ $show['title'] }}</div>
                                    <div class="truncate text-xs text-zinc-500">
                                        {{ $show['dj'] ?? ($show['is_autodj'] ? 'AutoDJ' : 'Resident DJ') }} · until {{ $show['end'] }}
                                    </div>
                                </div>
                            </a>
                        @empty
                            <div class="rounded-md border border-white/10 bg-[#1b1b1b] px-4 py-8 text-center text-sm text-zinc-500 sm:col-span-2">Schedule coming soon — check back.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
