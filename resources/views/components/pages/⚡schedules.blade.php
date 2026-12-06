<?php

use App\Models\DjProfile;
use App\Models\Schedule;
use Livewire\Component;

new class extends Component
{
    public array $days = [];
    public array $djs = [];
    public string $stationTz = 'America/New_York';

    public function mount(): void
    {
        $this->stationTz = Schedule::stationTimezone();

        $schedules = Schedule::with('djProfile')->orderBy('start_time')->get();

        for ($i = 0; $i < 7; $i++) {
            $this->days[$i] = [
                'name' => ucfirst(\Carbon\Carbon::create()->startOfWeek(\Carbon\Carbon::SUNDAY)->addDays($i)->format('l')),
                'shows' => [],
            ];
        }

        foreach ($schedules as $s) {
            if ($s->specific_date) {
                // One-off shows attach to their weekday column.
                $dow = (int) $s->specific_date->dayOfWeek;
            } else {
                $dow = (int) $s->day_of_week;
            }
            $this->days[$dow]['shows'][] = [
                'id' => $s->id,
                'title' => $s->show_title,
                'dj' => $s->djProfile?->stage_name,
                'dj_slug' => $s->djProfile?->slug,
                'genres' => $s->djProfile?->genres ?? [],
                'start' => substr((string) $s->start_time, 0, 5),
                'end' => substr((string) $s->end_time, 0, 5),
                'is_autodj' => (bool) $s->is_autodj,
                'live' => $s->isLiveNow(),
                'date' => $s->specific_date?->format('Y-m-d'),
            ];
        }

        $this->djs = DjProfile::orderBy('stage_name')->get(['id', 'stage_name', 'slug', 'genres'])
            ->map(fn ($d) => ['name' => $d->stage_name, 'slug' => $d->slug, 'genres' => $d->genres ?? []])
            ->all();
    }
};
?>

<div x-data="{
    tz: Intl.DateTimeFormat().resolvedOptions().timeZone,
    stationTz: @js($stationTz),
    djFilter: '',
    genreFilter: '',
    genres: [...new Set(@js(collect($djs)->flatMap(fn($d) => $d['genres'] ?? [])->filter()->all()))],
    tzOffsetMin(tz, date) {
        const dtf = new Intl.DateTimeFormat('en-US', {
            timeZone: tz, hour12: false,
            year: 'numeric', month: '2-digit', day: '2-digit',
            hour: '2-digit', minute: '2-digit', second: '2-digit',
        });
        const p = {};
        dtf.formatToParts(date).forEach((x) => { p[x.type] = x.value; });
        const asUTC = Date.UTC(+p.year, +p.month - 1, +p.day, +p.hour % 24, +p.minute, +p.second);
        return (asUTC - date.getTime()) / 60000;
    },
    convert(hhmm) {
        // Station wall-clock time → visitor's local time.
        const [h, m] = hhmm.split(':').map(Number);
        const base = new Date(); base.setHours(0, 0, 0, 0);
        const wallUTC = Date.UTC(base.getFullYear(), base.getMonth(), base.getDate(), h, m);
        const stationOffset = this.tzOffsetMin(this.stationTz, new Date(wallUTC));
        const utc = wallUTC - stationOffset * 60000;
        const visitorOffset = this.tzOffsetMin(this.tz, new Date(utc));
        const visitorDate = new Date(utc + visitorOffset * 60000);
        return visitorDate.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
    },
    match(show) {
        if (this.djFilter && show.dj !== this.djFilter) return false;
        if (this.genreFilter && !(show.genres || []).includes(this.genreFilter)) return false;
        return true;
    },
    liveNow(show) {
        // Approximate live check: compare visitor 'now' against today's window in station tz is complex;
        // we use a lightweight check via the schedule's is_live flag injected server-side instead.
        return show.live === true;
    }
}" class="">
    @include('partials.page-header', [
        'title' => 'Show Schedules',
        'subtitle' => 'All times shown in your local timezone — station time: '.$stationTz.'.',
        'crumb' => 'Home > Schedule',
    ])

    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <p class="mb-4 text-xs text-zinc-500">
        Your timezone: <span class="text-neon-300" x-text="tz.replace(/_/g, ' ')"></span>
        · Station time: <span x-text="stationTz.replace(/_/g, ' ')"></span>
    </p>

    {{-- Filters --}}
    <div class="card mb-6 flex flex-wrap items-center gap-3 px-4 py-3">
        <select x-model="djFilter" class="input !w-auto !py-1.5 text-xs">
            <option value="">All DJs</option>
            <template x-for="dj in @js($djs)" :key="dj.slug">
                <option :value="dj.name" x-text="dj.name"></option>
            </template>
        </select>
        <select x-model="genreFilter" class="input !w-auto !py-1.5 text-xs">
            <option value="">All genres</option>
            <template x-for="g in genres" :key="g">
                <option :value="g" x-text="g"></option>
            </template>
        </select>
        <button @click="djFilter=''; genreFilter=''" class="btn-ghost !px-3 !py-1.5 text-xs">Reset</button>
    </div>

    {{-- Weekly grid --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-7">
        @foreach ($days as $i => $day)
            <div class="card flex min-h-40 flex-col p-3">
                <div class="mb-2 flex items-center justify-between border-b border-ink-700 pb-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-zinc-400">{{ $day['name'] }}</span>
                    @php $todayDow = (int) now(\App\Models\Schedule::stationTimezone())->dayOfWeek; @endphp
                    @if ($i === $todayDow)
                        <span class="badge bg-neon-500/15 text-neon-300">Today</span>
                    @endif
                </div>
                <div class="flex-1 space-y-2">
                    @forelse ($day['shows'] as $show)
                        <div
                            x-show="match(@js($show))"
                            class="rounded-lg border border-ink-700 bg-ink-850 p-2.5"
                            :class="liveNow(@js($show)) && 'border-neon-500/50'"
                        >
                            <div class="flex items-center gap-1.5">
                                <span x-show="liveNow(@js($show))" class="relative flex h-1.5 w-1.5 shrink-0">
                                    <span class="absolute h-full w-full animate-ping rounded-full bg-red-400 opacity-70"></span>
                                    <span class="relative h-1.5 w-1.5 rounded-full bg-red-400"></span>
                                </span>
                                <span class="text-[11px] font-bold text-neon-300" x-text="convert('{{ $show['start'] }}') + ' – ' + convert('{{ $show['end'] }}')"></span>
                            </div>
                            <div class="mt-0.5 truncate text-xs font-semibold text-white">{{ $show['title'] }}</div>
                            <div class="truncate text-[11px] text-zinc-500">
                                @if ($show['dj_slug'])
                                    <a href="{{ route('djs.show', $show['dj_slug']) }}" wire:navigate class="hover:text-neon-300">{{ $show['dj'] }}</a>
                                @else
                                    {{ $show['dj'] ?? ($show['is_autodj'] ? 'AutoDJ' : 'Resident') }}
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="py-4 text-center text-[11px] text-zinc-700">No shows</div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>
    </div>
</div>
