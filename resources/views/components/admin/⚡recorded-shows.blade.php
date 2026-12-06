<?php

use App\Models\DjProfile;
use App\Models\RecordedShow;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public array $shows = [];
    public array $djs = [];

    public ?int $editId = null;
    public string $title = '';
    public string $dj_profile_id = '';
    public string $description = '';
    public $audio_file;
    public $artwork_file;

    public function mount(): void
    {
        $this->load();
        $this->djs = DjProfile::orderBy('stage_name')->get()->map(fn ($d) => ['id' => $d->id, 'name' => $d->stage_name])->all();
    }

    private function load(): void
    {
        $this->shows = RecordedShow::with('djProfile')->latest()->limit(100)->get()
            ->map(fn ($r) => [
                'id' => $r->id, 'slug' => $r->slug, 'title' => $r->title,
                'dj' => $r->djProfile?->stage_name, 'duration' => $r->duration,
                'plays' => $r->plays, 'downloads' => $r->downloads,
                'size' => Storage::disk('public')->exists($r->file_path) ? Storage::disk('public')->size($r->file_path) : 0,
            ])->all();
    }

    public function edit(int $id): void
    {
        $r = RecordedShow::findOrFail($id);
        $this->editId = $r->id;
        $this->title = $r->title;
        $this->dj_profile_id = (string) ($r->dj_profile_id ?? '');
        $this->description = (string) $r->description;
    }

    public function resetForm(): void
    {
        $this->editId = null;
        $this->reset(['title', 'dj_profile_id', 'description', 'audio_file', 'artwork_file']);
        $this->resetValidation();
    }

    public function save(): void
    {
        $rules = [
            'title' => 'required|string|max:255',
            'dj_profile_id' => 'nullable|integer|exists:dj_profiles,id',
            'description' => 'nullable|string|max:5000',
            'artwork_file' => 'nullable|image|max:4096',
        ];
        if (! $this->editId) {
            $rules['audio_file'] = 'required|file|mimes:mp3,wav,ogg,m4a,aac|max:512000'; // 500MB
        } else {
            $rules['audio_file'] = 'nullable|file|mimes:mp3,wav,ogg,m4a,aac|max:512000';
        }
        $this->validate($rules);

        $data = [
            'title' => $this->title,
            'dj_profile_id' => $this->dj_profile_id ?: null,
            'description' => $this->description ?: null,
        ];

        if ($this->artwork_file) {
            $data['artwork_path'] = $this->artwork_file->store('recordings/art', 'public');
        }

        if ($this->audio_file) {
            $path = $this->audio_file->store('recordings', 'public');
            $data['file_path'] = $path;
            $data['duration'] = $this->probeDuration($this->audio_file->getRealPath());
        }

        if ($this->editId) {
            RecordedShow::findOrFail($this->editId)->update($data);
        } else {
            RecordedShow::create($data);
        }

        $this->resetForm();
        $this->load();
    }

    public function delete(int $id): void
    {
        $r = RecordedShow::find($id);
        if ($r) {
            Storage::disk('public')->delete($r->file_path);
            if ($r->artwork_path) {
                Storage::disk('public')->delete($r->artwork_path);
            }
            $r->delete();
            $this->load();
        }
    }

    private function probeDuration(?string $path): int
    {
        if (! $path) {
            return 0;
        }
        foreach (['/usr/bin/ffprobe', '/usr/local/bin/ffprobe'] as $bin) {
            if (is_executable($bin)) {
                $out = @shell_exec($bin.' -v quiet -show_entries format=duration -of csv=p=0 '.escapeshellarg($path).' 2>/dev/null');
                if ($out) {
                    return (int) round((float) trim($out));
                }
            }
        }

        return 0;
    }
};
?>

<div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
    <h1 class="font-display text-3xl font-black text-white">Recorded Shows</h1>
    <p class="mt-1 text-sm text-zinc-500">Uploads use Livewire's chunked uploader (supports 500MB+ files). Files land on the <code>public</code> disk — point <code>FILESYSTEM_DISK</code> at S3/R2 for production.</p>

    <div class="mt-8 grid gap-6 lg:grid-cols-3">
        <div class="card h-fit p-5">
            <h2 class="font-display text-lg font-bold text-white">{{ $editId ? 'Edit Show' : 'Upload Show' }}</h2>
            <form wire:submit="save" class="mt-4 space-y-3">
                <div><label class="label">Title</label><input wire:model="title" class="input" /></div>
                @error('title') <div class="text-xs text-red-400">{{ $message }}</div> @enderror
                <div>
                    <label class="label">DJ</label>
                    <select wire:model="dj_profile_id" class="input">
                        <option value="">— unassigned —</option>
                        @foreach ($djs as $d)<option value="{{ $d['id'] }}">{{ $d['name'] }}</option>@endforeach
                    </select>
                </div>
                <div><label class="label">Description</label><textarea wire:model="description" rows="3" class="input"></textarea></div>
                <div>
                    <label class="label">Audio file {{ $editId ? '(optional — replaces existing)' : '*' }}</label>
                    <input type="file" wire:model="audio_file" accept="audio/*" class="input !py-1.5 text-xs" />
                    <div wire:loading wire:target="audio_file" class="mt-1 text-xs text-neon-300">Uploading…</div>
                    @error('audio_file') <div class="text-xs text-red-400">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="label">Artwork (optional)</label>
                    <input type="file" wire:model="artwork_file" accept="image/*" class="input !py-1.5 text-xs" />
                    @error('artwork_file') <div class="text-xs text-red-400">{{ $message }}</div> @enderror
                </div>
                <div class="flex gap-2 pt-2">
                    <button type="submit" class="btn-primary flex-1" wire:loading.attr="disabled">{{ $editId ? 'Update' : 'Upload' }}</button>
                    @if ($editId)<button type="button" wire:click="resetForm" class="btn-ghost">Cancel</button>@endif
                </div>
            </form>
        </div>

        <div class="card overflow-hidden lg:col-span-2">
            <table class="w-full text-sm">
                <thead class="bg-ink-900 text-left text-[11px] uppercase tracking-wider text-zinc-500">
                    <tr><th class="px-4 py-3">Show</th><th class="px-4 py-3">Length</th><th class="px-4 py-3">Size</th><th class="px-4 py-3 text-right">Plays / DL</th><th class="px-4 py-3"></th></tr>
                </thead>
                <tbody class="divide-y divide-ink-700">
                    @forelse ($shows as $s)
                        <tr class="hover:bg-ink-850/60">
                            <td class="px-4 py-3">
                                <div class="font-semibold text-white">{{ $s['title'] }}</div>
                                <div class="text-xs text-zinc-500">{{ $s['dj'] ?? '—' }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs text-zinc-400">{{ $s['duration'] ? gmdate('H:i:s', $s['duration']) : '—' }}</td>
                            <td class="px-4 py-3 text-xs text-zinc-400">{{ $s['size'] ? number_format($s['size'] / 1048576, 1).' MB' : '—' }}</td>
                            <td class="px-4 py-3 text-right text-xs text-zinc-400">{{ number_format($s['plays']) }} / {{ number_format($s['downloads']) }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('recordings.stream', $s['slug']) }}" target="_blank" class="text-xs text-neon-400 hover:underline">Play</a>
                                <button wire:click="edit({{ $s['id'] }})" class="ml-3 text-xs text-zinc-400 hover:underline">Edit</button>
                                <button wire:click="delete({{ $s['id'] }})" wire:confirm="Delete {{ $s['title'] }} and its file?" class="ml-3 text-xs text-red-400 hover:underline">Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-zinc-600">No recorded shows yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
