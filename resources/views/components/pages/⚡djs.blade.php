<?php

use App\Models\DjProfile;
use Livewire\Component;

new class extends Component
{
    public array $djs = [];

    public function mount(): void
    {
        $this->djs = DjProfile::orderBy('is_featured', 'desc')->orderBy('stage_name')->get()->map(fn ($d) => [
            'name' => $d->stage_name,
            'slug' => $d->slug,
            'bio' => \Illuminate\Support\Str::limit($d->bio, 140),
            'genres' => $d->genres ?? [],
            'avatar' => $d->avatar_path ? asset('storage/'.$d->avatar_path) : null,
            'featured' => (bool) $d->is_featured,
            'shows_count' => $d->schedules()->count(),
        ])->all();
    }
};
?>

<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8" x-data="{ q: '' }">
    <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="font-display text-3xl font-black text-white">Resident DJs</h1>
            <p class="mt-1 text-sm text-zinc-500">The selectors behind the sound.</p>
        </div>
        <input x-model="q" placeholder="Search DJs…" class="input sm:max-w-xs" />
    </div>

    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        @forelse ($djs as $dj)
            <a
                href="{{ route('djs.show', $dj['slug']) }}"
                wire:navigate
                x-show="!q || @js(strtolower($dj['name'].' '.implode(' ', $dj['genres']))).includes(q.toLowerCase())"
                class="card group overflow-hidden transition hover:border-neon-500/50"
            >
                <div class="relative flex h-36 items-center justify-center bg-gradient-to-br from-ink-800 to-ink-700">
                    @if ($dj['avatar'])
                        <img src="{{ $dj['avatar'] }}" class="h-full w-full object-cover" alt="{{ $dj['name'] }}" />
                    @else
                        <span class="font-display text-4xl font-black text-ink-500">{{ strtoupper(mb_substr($dj['name'], 0, 2)) }}</span>
                    @endif
                    @if ($dj['featured'])
                        <span class="badge absolute right-3 top-3 bg-pulse-500/20 text-pulse-400">Featured</span>
                    @endif
                </div>
                <div class="p-4">
                    <h3 class="font-semibold text-white group-hover:text-neon-300">{{ $dj['name'] }}</h3>
                    @if ($dj['bio'])
                        <p class="mt-1 line-clamp-2 text-xs text-zinc-500">{{ $dj['bio'] }}</p>
                    @endif
                    <div class="mt-2 flex flex-wrap gap-1">
                        @foreach (array_slice($dj['genres'], 0, 3) as $genre)
                            <span class="badge bg-ink-700 text-zinc-400">{{ $genre }}</span>
                        @endforeach
                    </div>
                </div>
            </a>
        @empty
            <div class="card col-span-full px-6 py-12 text-center text-sm text-zinc-500">No DJs yet — check back soon.</div>
        @endforelse
    </div>
</div>
