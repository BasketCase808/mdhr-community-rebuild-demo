<?php

use App\Models\DjProfile;
use App\Models\Schedule;
use Livewire\Component;

new class extends Component
{
    public DjProfile $dj;

    public array $upcoming = [];
    public array $mixes = [];

    public function mount(DjProfile $dj): void
    {
        $this->dj = $dj->load('schedules.djProfile');

        $tz = Schedule::stationTimezone();
        $now = \Illuminate\Support\Carbon::now($tz);
        $today = $now->copy()->startOfDay();

        $this->upcoming = $dj->schedules()
            ->where(fn ($q) => $q->whereNull('specific_date')->orWhere('specific_date', '>=', $today->toDateString()))
            ->orderBy('day_of_week')->orderBy('start_time')
            ->limit(8)->get()
            ->map(function ($s) use ($today) {
                $date = $s->specific_date
                    ? $s->specific_date->copy()
                    : $today->copy()->addDays(((int) $s->day_of_week - (int) $today->dayOfWeek + 7) % 7);

                return [
                    'title' => $s->show_title,
                    'day' => $date->format('D M j'),
                    'start' => substr((string) $s->start_time, 0, 5),
                    'end' => substr((string) $s->end_time, 0, 5),
                ];
            })->all();

        $this->mixes = $dj->recordedShows()->latest()->limit(6)->get()->map(fn ($r) => [
            'title' => $r->title,
            'slug' => $r->slug,
            'duration' => $r->duration,
            'artwork' => $r->artworkUrl(),
            'plays' => $r->plays,
            'stream' => $r->streamUrl(),
            'download' => $r->downloadUrl(),
        ])->all();
    }

    public function playShow(string $slug): void
    {
        $show = \App\Models\RecordedShow::where('slug', $slug)->first();
        if (! $show) {
            return;
        }
        $payload = json_encode(['type' => 'recording', 'url' => $show->streamUrl(), 'title' => $show->title, 'artist' => $show->djProfile?->stage_name, 'artwork' => $show->artworkUrl(), 'duration' => $show->duration]);
        $this->js("window.dispatchEvent(new CustomEvent('mdh:play', {detail: {$payload}}))");
    }
};
?>

<div>
    @include('partials.page-header', [
        'title' => $dj->stage_name,
        'subtitle' => 'Resident DJ'.($dj->is_featured ? ' · Featured' : ''),
        'crumb' => 'Home > DJs > '.$dj->stage_name,
    ])

    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    {{-- Header --}}
    <div class="card mb-8 flex flex-col gap-6 p-6 sm:flex-row sm:items-center sm:p-8">
        <div class="flex h-28 w-28 shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-ink-600 bg-ink-800">
            @if ($dj->avatar_path)
                <img src="{{ asset('storage/'.$dj->avatar_path) }}" class="h-full w-full object-cover" alt="{{ $dj->stage_name }}" />
            @else
                <span class="font-display text-3xl font-black text-ink-500">{{ strtoupper(mb_substr($dj->stage_name, 0, 2)) }}</span>
            @endif
        </div>
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
                @if ($dj->is_featured)
                    <span class="badge bg-pulse-500/20 text-pulse-400">Featured</span>
                @endif
            </div>
            <div class="mt-2 flex flex-wrap gap-1.5">
                @foreach ($dj->genres ?? [] as $genre)
                    <span class="badge bg-ink-700 text-zinc-400">{{ $genre }}</span>
                @endforeach
            </div>
            @if ($dj->bio)
                <p class="mt-3 max-w-2xl text-sm leading-relaxed text-zinc-400">{{ $dj->bio }}</p>
            @endif
            @php $socials = $dj->socials_json ?? []; @endphp
            @if ($socials)
                <div class="mt-3 flex gap-2">
                    @foreach ($socials as $label => $url)
                        <a href="{{ $url }}" target="_blank" rel="noopener" class="btn-ghost !px-3 !py-1 text-xs">{{ ucfirst($label) }}</a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="grid gap-8 lg:grid-cols-3">
        {{-- Upcoming slots --}}
        <div class="lg:col-span-1">
            <h2 class="mb-3 font-display text-lg font-bold text-white">Upcoming Slots</h2>
            <div class="card divide-y divide-ink-700">
                @forelse ($upcoming as $slot)
                    <div class="flex items-center justify-between px-4 py-3">
                        <div>
                            <div class="text-sm font-semibold text-white">{{ $slot['title'] }}</div>
                            <div class="text-xs text-zinc-500">{{ $slot['day'] }} · {{ $slot['start'] }}–{{ $slot['end'] }}</div>
                        </div>
                    </div>
                @empty
                    <div class="px-4 py-6 text-center text-sm text-zinc-600">No upcoming shows scheduled.</div>
                @endforelse
            </div>
        </div>

        {{-- Mixes --}}
        <div class="lg:col-span-2">
            <h2 class="mb-3 font-display text-lg font-bold text-white">Recorded Mixes</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                @forelse ($mixes as $mix)
                    <div class="card overflow-hidden">
                        <div class="flex h-32 items-center justify-center bg-ink-800">
                            @if ($mix['artwork'])
                                <img src="{{ $mix['artwork'] }}" class="h-full w-full object-cover" alt="" />
                            @else
                                <svg class="h-10 w-10 text-ink-600" fill="currentColor" viewBox="0 0 24 24"><path d="M12 3v10.55A4 4 0 1014 17V7h4V3h-6z"/></svg>
                            @endif
                        </div>
                        <div class="p-4">
                            <div class="truncate font-semibold text-white">{{ $mix['title'] }}</div>
                            <div class="mt-0.5 text-xs text-zinc-500">
                                {{ $mix['duration'] ? gmdate('H:i:s', $mix['duration']) : '—' }} · {{ number_format($mix['plays']) }} plays
                            </div>
                            <div class="mt-3 flex gap-2">
                                <button wire:click="playShow('{{ $mix['slug'] }}')" class="btn-primary flex-1 !py-1.5 text-xs">
                                    <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                    Play
                                </button>
                                <a href="{{ $mix['download'] }}" class="btn-ghost !px-3 !py-1.5 text-xs" title="Download">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                                </a>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="card col-span-full px-6 py-10 text-center text-sm text-zinc-600">No mixes uploaded yet.</div>
                @endforelse
            </div>
        </div>
    </div>
    </div>
</div>
