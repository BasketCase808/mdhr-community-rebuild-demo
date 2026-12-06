<?php

use App\Models\DjProfile;
use App\Models\RecordedShow;
use Livewire\Component;

new class extends Component
{
    public string $search = '';
    public string $djFilter = '';
    public array $djs = [];
    public array $shows = [];

    public function mount(): void
    {
        $this->djs = DjProfile::orderBy('stage_name')->get(['id', 'stage_name'])->map(fn ($d) => ['id' => $d->id, 'name' => $d->stage_name])->all();
        $this->loadShows();
    }

    public function updated($property): void
    {
        if (in_array($property, ['search', 'djFilter'])) {
            $this->loadShows();
        }
    }

    private function loadShows(): void
    {
        $this->shows = RecordedShow::with('djProfile')
            ->when($this->search, fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%{$this->search}%")->orWhere('description', 'like', "%{$this->search}%")))
            ->when($this->djFilter, fn ($q) => $q->where('dj_profile_id', $this->djFilter))
            ->latest()->limit(60)->get()
            ->map(fn ($r) => [
                'slug' => $r->slug,
                'title' => $r->title,
                'dj' => $r->djProfile?->stage_name,
                'dj_slug' => $r->djProfile?->slug,
                'description' => \Illuminate\Support\Str::limit($r->description, 120),
                'duration' => $r->duration,
                'artwork' => $r->artworkUrl(),
                'plays' => $r->plays,
                'downloads' => $r->downloads,
                'stream' => $r->streamUrl(),
                'download' => $r->downloadUrl(),
            ])->all();
    }

    public function playShow(string $slug): void
    {
        $show = RecordedShow::where('slug', $slug)->first();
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
        'title' => 'Recorded Shows',
        'subtitle' => 'The archive — every set, ready to replay in the bottom player.',
        'crumb' => 'Home > On Demand',
    ])

    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="card mb-6 flex flex-wrap gap-3 px-4 py-3">
        <input wire:model.live.debounce.300ms="search" placeholder="Search titles…" class="input flex-1 sm:max-w-xs" />
        <select wire:model.live="djFilter" class="input !w-auto">
            <option value="">All DJs</option>
            @foreach ($djs as $dj)
                <option value="{{ $dj['id'] }}">{{ $dj['name'] }}</option>
            @endforeach
        </select>
    </div>

    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        @forelse ($shows as $show)
            <div class="card group flex flex-col overflow-hidden transition hover:border-neon-500/50">
                <div class="relative flex h-36 items-center justify-center bg-ink-800">
                    @if ($show['artwork'])
                        <img src="{{ $show['artwork'] }}" class="h-full w-full object-cover" alt="" />
                    @else
                        <svg class="h-10 w-10 text-ink-600" fill="currentColor" viewBox="0 0 24 24"><path d="M12 3v10.55A4 4 0 1014 17V7h4V3h-6z"/></svg>
                    @endif
                    <span class="badge absolute left-3 top-3 bg-ink-950/80 text-zinc-300">{{ $show['duration'] ? gmdate('H:i:s', $show['duration']) : '—' }}</span>
                </div>
                <div class="flex flex-1 flex-col p-4">
                    <h3 class="font-semibold text-white group-hover:text-neon-300">{{ $show['title'] }}</h3>
                    <div class="mt-0.5 text-xs text-zinc-500">
                        @if ($show['dj_slug'])
                            <a href="{{ route('djs.show', $show['dj_slug']) }}" wire:navigate class="hover:text-neon-300">{{ $show['dj'] }}</a>
                        @else
                            {{ $show['dj'] ?? 'Resident DJ' }}
                        @endif
                        · {{ number_format($show['plays']) }} plays
                    </div>
                    @if ($show['description'])
                        <p class="mt-2 line-clamp-2 text-xs text-zinc-600">{{ $show['description'] }}</p>
                    @endif
                    <div class="mt-auto flex gap-2 pt-4">
                        <button wire:click="playShow('{{ $show['slug'] }}')" class="btn-primary flex-1 !py-1.5 text-xs">
                            <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                            Play
                        </button>
                        <a href="{{ $show['download'] }}" class="btn-ghost !px-3 !py-1.5 text-xs" title="Download ({{ number_format($show['downloads']) }} downloads)">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                        </a>
                    </div>
                </div>
            </div>
        @empty
            <div class="card col-span-full px-6 py-12 text-center text-sm text-zinc-500">No recorded shows found.</div>
        @endforelse
    </div>
    </div>
</div>
