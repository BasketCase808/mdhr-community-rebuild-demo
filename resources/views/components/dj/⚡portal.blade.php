<?php

use App\Models\DjProfile;
use App\Models\RecordedShow;
use App\Models\Schedule;
use App\Models\StreamCredential;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public ?DjProfile $profile = null;
    public array $slots = [];
    public array $requests = [];
    public array $mixes = [];
    public array $credentials = [];

    public string $title = '';
    public string $description = '';
    public $audio_file;
    public $artwork_file;

    public function mount(): void
    {
        $this->profile = DjProfile::where('user_id', auth()->id())->first();
        if (! $this->profile) {
            return;
        }
        $this->loadData();
    }

    private function loadData(): void
    {
        $tz = Schedule::stationTimezone();
        $now = \Illuminate\Support\Carbon::now($tz);
        $today = $now->copy()->startOfDay();

        $this->slots = $this->profile->schedules()
            ->where(fn ($q) => $q->whereNull('specific_date')->orWhere('specific_date', '>=', $today->toDateString()))
            ->orderBy('day_of_week')->orderBy('start_time')->limit(20)->get()
            ->map(fn ($s) => [
                'title' => $s->show_title,
                'day' => $s->specific_date ? $s->specific_date->format('D M j') : ucfirst(\Carbon\Carbon::create()->startOfWeek(\Carbon\Carbon::SUNDAY)->addDays((int) $s->day_of_week)->format('l')),
                'start' => substr((string) $s->start_time, 0, 5),
                'end' => substr((string) $s->end_time, 0, 5),
            ])->all();

        $this->mixes = $this->profile->recordedShows()->latest()->limit(20)->get()
            ->map(fn ($r) => [
                'id' => $r->id, 'title' => $r->title, 'duration' => $r->duration,
                'plays' => $r->plays, 'downloads' => $r->downloads,
            ])->all();

        $this->credentials = $this->profile->streamCredentials()->get()
            ->map(fn ($c) => [
                'mount' => $c->mount,
                'username' => $c->username,
                'active' => (bool) $c->is_active,
            ])->all();
    }

    public function receiveTrackRequest(array $e): void
    {
        $this->requests[] = ['id' => $e['id'], 'name' => $e['name'], 'body' => $e['body'], 'time' => now()->format('H:i')];
        if (count($this->requests) > 20) {
            $this->requests = array_slice($this->requests, -20);
        }
    }

    public function uploadMix(): void
    {
        $this->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'audio_file' => 'required|file|mimes:mp3,wav,ogg,m4a,aac|max:512000',
            'artwork_file' => 'nullable|image|max:4096',
        ]);

        $data = [
            'dj_profile_id' => $this->profile->id,
            'title' => $this->title,
            'description' => $this->description ?: null,
            'file_path' => $this->audio_file->store('recordings', 'public'),
            'duration' => $this->probeDuration($this->audio_file->getRealPath()),
        ];
        if ($this->artwork_file) {
            $data['artwork_path'] = $this->artwork_file->store('recordings/art', 'public');
        }

        RecordedShow::create($data);
        $this->reset(['title', 'description', 'audio_file', 'artwork_file']);
        $this->loadData();
    }

    public function deleteMix(int $id): void
    {
        $r = $this->profile->recordedShows()->find($id);
        if ($r) {
            Storage::disk('public')->delete($r->file_path);
            $r->delete();
            $this->loadData();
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

<div
    x-data
    x-init="
        window.Echo?.channel('dj-requests')
            .listen('.track-request', (e) => $wire.receiveTrackRequest(e));
    "
    class=""
>
    @include('partials.page-header', [
        'title' => 'DJ Portal',
        'subtitle' => $profile ? $profile->stage_name.' — your slots, mixes, and stream credentials.' : 'Your slots, mixes, and stream credentials.',
        'crumb' => 'DJ Portal',
    ])

    <div class="mx-auto max-w-5xl px-4 pb-16 pt-8 sm:px-6 lg:px-8">
    @if (! $profile)
        <div class="card p-8 text-center text-sm text-zinc-500">
            No DJ profile is linked to your account yet. Ask an admin to link one under <strong>Admin → DJ Roster</strong>.
        </div>
    @else

        <div class="mt-8 grid gap-6 lg:grid-cols-2">
            {{-- Stream credentials --}}
            <div class="card p-5">
                <h2 class="font-display text-lg font-bold text-white">Stream Credentials</h2>
                <p class="mt-1 text-xs text-zinc-500">Use these in Mixxx / Serato / Traktor / Rekordbox (Icecast source output, self-hosted mode).</p>
                <div class="mt-4 space-y-2">
                    @forelse ($credentials as $c)
                        <div class="rounded-lg border border-ink-700 bg-ink-850 px-3 py-2 font-mono text-xs">
                            <div>Server: <span class="text-neon-300">{{ request()->getHost() }}:8000</span></div>
                            <div>Mount: <span class="text-neon-300">{{ $c['mount'] }}</span> · User: <span class="text-neon-300">{{ $c['username'] }}</span></div>
                            <div class="mt-1 text-[10px] text-zinc-600">Passwords are shown once at generation — ask an admin to reset if lost.</div>
                        </div>
                    @empty
                        <div class="text-sm text-zinc-600">No credentials yet — ask an admin to generate one in the Stream Hub.</div>
                    @endforelse
                </div>
            </div>

            {{-- Track ID requests --}}
            <div class="card p-5">
                <h2 class="font-display text-lg font-bold text-white">Track ID Requests</h2>
                <p class="mt-1 text-xs text-zinc-500">Listeners ping you from the chatroom.</p>
                <div class="mt-4 max-h-48 space-y-2 overflow-y-auto">
                    @forelse (array_reverse($requests) as $r)
                        <div class="rounded-lg border border-ink-700 bg-ink-850 px-3 py-2 text-sm">
                            <span class="font-semibold text-pulse-300">{{ $r['name'] }}</span>
                            <span class="ml-1 text-zinc-400">{{ $r['body'] }}</span>
                            <span class="ml-2 text-[10px] text-zinc-600">{{ $r['time'] }}</span>
                        </div>
                    @empty
                        <div class="text-sm text-zinc-600">No requests yet.</div>
                    @endforelse
                </div>
            </div>

            {{-- Upcoming slots --}}
            <div class="card p-5">
                <h2 class="font-display text-lg font-bold text-white">Your Upcoming Slots</h2>
                <div class="mt-4 space-y-2">
                    @forelse ($slots as $s)
                        <div class="flex items-center justify-between rounded-lg border border-ink-700 bg-ink-850 px-3 py-2 text-sm">
                            <div>
                                <div class="font-semibold text-white">{{ $s['title'] }}</div>
                                <div class="text-xs text-zinc-500">{{ $s['day'] }}</div>
                            </div>
                            <span class="font-mono text-xs text-neon-300">{{ $s['start'] }}–{{ $s['end'] }}</span>
                        </div>
                    @empty
                        <div class="text-sm text-zinc-600">Nothing scheduled.</div>
                    @endforelse
                </div>
            </div>

            {{-- Upload mix --}}
            <div class="card p-5">
                <h2 class="font-display text-lg font-bold text-white">Upload a Mix</h2>
                <form wire:submit="uploadMix" class="mt-4 space-y-3">
                    <input wire:model="title" placeholder="Mix title" class="input" />
                    @error('title') <div class="text-xs text-red-400">{{ $message }}</div> @enderror
                    <textarea wire:model="description" rows="2" placeholder="Description (optional)" class="input"></textarea>
                    <input type="file" wire:model="audio_file" accept="audio/*" class="input !py-1.5 text-xs" />
                    <div wire:loading wire:target="audio_file" class="text-xs text-neon-300">Uploading…</div>
                    @error('audio_file') <div class="text-xs text-red-400">{{ $message }}</div> @enderror
                    <input type="file" wire:model="artwork_file" accept="image/*" class="input !py-1.5 text-xs" />
                    <button class="btn-primary w-full" wire:loading.attr="disabled">Upload Mix</button>
                </form>
            </div>

            {{-- My mixes --}}
            <div class="card overflow-hidden lg:col-span-2">
                <table class="w-full text-sm">
                    <thead class="bg-ink-900 text-left text-[11px] uppercase tracking-wider text-zinc-500">
                        <tr><th class="px-4 py-3">Mix</th><th class="px-4 py-3">Length</th><th class="px-4 py-3 text-right">Plays / DL</th><th class="px-4 py-3"></th></tr>
                    </thead>
                    <tbody class="divide-y divide-ink-700">
                        @forelse ($mixes as $m)
                            <tr>
                                <td class="px-4 py-3 font-semibold text-white">{{ $m['title'] }}</td>
                                <td class="px-4 py-3 text-xs text-zinc-400">{{ $m['duration'] ? gmdate('H:i:s', $m['duration']) : '—' }}</td>
                                <td class="px-4 py-3 text-right text-xs text-zinc-400">{{ number_format($m['plays']) }} / {{ number_format($m['downloads']) }}</td>
                                <td class="px-4 py-3 text-right"><button wire:click="deleteMix({{ $m['id'] }})" wire:confirm="Delete this mix?" class="text-xs text-red-400 hover:underline">Delete</button></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-6 text-center text-zinc-600">No mixes uploaded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
    </div>
</div>
