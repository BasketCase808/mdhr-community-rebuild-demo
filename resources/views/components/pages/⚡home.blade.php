<?php

use App\Services\NowPlayingService;
use App\Services\StreamManager;
use Livewire\Component;

new class extends Component
{
    public array $payload = [];
    public array $upcoming = [];

    public function mount(NowPlayingService $nowPlaying): void
    {
        $this->payload = $nowPlaying->payload();
        $this->upcoming = $this->nextShows(6);
    }

    private function nextShows(int $limit): array
    {
        $tz = \App\Models\Schedule::stationTimezone();
        $now = \Illuminate\Support\Carbon::now($tz);
        $today = $now->copy()->startOfDay();

        $shows = \App\Models\Schedule::with('djProfile')
            ->whereNull('specific_date')
            ->orWhere('specific_date', '>=', $today->toDateString())
            ->get();

        return $shows
            ->map(function ($s) use ($today) {
                // Next occurrence date for this schedule.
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

<div>
    {{-- Hero --}}
    <section class="relative overflow-hidden">
        <div class="pointer-events-none absolute inset-0">
            <div class="absolute -top-32 left-1/2 h-96 w-[42rem] -translate-x-1/2 rounded-full bg-neon-500/10 blur-3xl"></div>
            <div class="absolute bottom-0 right-0 h-64 w-96 rounded-full bg-pulse-500/10 blur-3xl"></div>
        </div>

        <div class="relative mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-24 lg:px-8">
            <div class="flex flex-col items-center text-center">
                <span class="badge mb-4 border border-neon-500/40 bg-neon-500/10 text-neon-300">
                    <span class="relative flex h-1.5 w-1.5">
                        <span class="absolute h-full w-full animate-ping rounded-full bg-neon-400 opacity-70"></span>
                        <span class="relative h-1.5 w-1.5 rounded-full bg-neon-400"></span>
                    </span>
                    On Air Now
                </span>

                <h1 class="font-display text-4xl font-black tracking-tight text-white sm:text-6xl lg:text-7xl">
                    MOVE <span class="text-neon-400">DA</span> <span class="text-pulse-400">HOUSE</span>
                </h1>
                <p class="mt-4 max-w-xl text-base text-zinc-400 sm:text-lg">
                    Underground house music, live from the booth. Zero login required — just tune in.
                </p>

                <div class="card mt-8 flex w-full max-w-md flex-col items-center gap-3 px-6 py-5">
                    <div class="text-[11px] font-bold uppercase tracking-[0.25em] text-zinc-500">Now Playing</div>
                    <div id="mdh-now-title" class="text-center">
                        <div class="font-semibold text-white">{{ $payload['meta']['title'] ?? 'Move Da House' }}</div>
                        <div class="text-sm text-neon-300">{{ $payload['meta']['artist'] ?? 'Live' }}</div>
                    </div>

                    <button
                        onclick="window.dispatchEvent(new CustomEvent('mdh:toggle'))"
                        class="btn-primary mt-2 w-full !py-3 text-base"
                    >
                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                        Tune In Live
                    </button>
                    <div class="text-[11px] text-zinc-600">Autoplay may require one click — the player persists across every page.</div>
                </div>

                {{-- On Air schedule strip --}}
                <div class="mt-8 grid w-full max-w-3xl gap-3 sm:grid-cols-3">
                    @foreach (['previous' => 'Previous', 'now' => 'On Air Now', 'next' => 'Up Next'] as $key => $label)
                        <div class="card px-4 py-3 text-left">
                            <div class="text-[10px] font-bold uppercase tracking-[0.2em] text-zinc-500">{{ $label }}</div>
                            <div class="mt-1 truncate text-sm font-semibold text-white">
                                {{ $payload['schedule'][$key]['title'] ?? '—' }}
                            </div>
                            <div class="truncate text-xs text-neon-300">
                                {{ $payload['schedule'][$key]['dj'] ?? ($payload['schedule'][$key]['is_autodj'] ?? false ? 'AutoDJ' : '') }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- Kick.com video embed --}}
    @if ($payload['kick'] ?? null)
        <section class="mx-auto max-w-7xl px-4 pb-8 sm:px-6 lg:px-8">
            <div class="card overflow-hidden">
                <div class="flex items-center justify-between border-b border-ink-700 px-4 py-2.5">
                    <div class="flex items-center gap-2 text-sm font-semibold text-zinc-300">
                        <span class="badge bg-pulse-500/15 text-pulse-400">LIVE VIDEO</span>
                        Kick.com booth cam
                    </div>
                    <a href="{{ $payload['kick'] }}" target="_blank" rel="noopener" class="text-xs text-neon-400 hover:underline">Open on Kick ↗</a>
                </div>
                <div class="relative aspect-video w-full bg-black">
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
            </div>
        </section>
    @else
        <section class="mx-auto max-w-7xl px-4 pb-8 sm:px-6 lg:px-8">
            <div class="card flex aspect-video w-full flex-col items-center justify-center gap-3 border-dashed bg-ink-900/50 text-center">
                <div class="font-display text-lg font-bold text-zinc-500">BOOTH CAM OFFLINE</div>
                <p class="max-w-sm text-sm text-zinc-600">The Kick.com video stream isn't live right now. Check back during scheduled shows.</p>
            </div>
        </section>
    @endif

    {{-- Upcoming shows --}}
    <section class="mx-auto max-w-7xl px-4 pb-16 sm:px-6 lg:px-8">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="font-display text-xl font-bold text-white">This Week</h2>
            <a href="{{ route('schedules') }}" wire:navigate class="text-sm text-neon-400 hover:underline">Full schedule →</a>
        </div>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($upcoming as $show)
                <a href="{{ $show['slug'] ? route('djs.show', $show['slug']) : route('schedules') }}" wire:navigate class="card group flex items-center gap-4 px-4 py-3 transition hover:border-neon-500/50">
                    <div class="flex h-12 w-14 shrink-0 flex-col items-center justify-center rounded-lg border border-ink-600 bg-ink-800">
                        <span class="text-[10px] font-bold uppercase text-zinc-500">{{ $show['day'] }}</span>
                        <span class="text-xs font-bold text-neon-300">{{ $show['start'] }}</span>
                    </div>
                    <div class="min-w-0">
                        <div class="truncate text-sm font-semibold text-white group-hover:text-neon-300">{{ $show['title'] }}</div>
                        <div class="truncate text-xs text-zinc-500">
                            {{ $show['dj'] ?? ($show['is_autodj'] ? 'AutoDJ' : 'Resident DJ') }} · until {{ $show['end'] }}
                        </div>
                    </div>
                </a>
            @empty
                <div class="card col-span-full px-4 py-8 text-center text-sm text-zinc-500">Schedule coming soon — check back.</div>
            @endforelse
        </div>
    </section>
</div>
