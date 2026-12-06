<?php

use App\Models\AutodjTrack;
use App\Models\DjProfile;
use App\Models\Setting;
use App\Models\StreamCredential;
use App\Services\StreamManager;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    // Stream settings
    public string $stream_mode = 'external';
    public string $external_stream_url = '';
    public string $selfhosted_mount = '/live';
    public string $kick_slug = '';
    public bool $kick_enabled = true;
    public bool $chat_enabled = true;
    public bool $chat_killswitch = false;
    public string $station_timezone = 'America/New_York';
    public string $default_visualizer = 'spectrum';

    // AutoDJ
    public string $track_title = '';
    public string $track_artist = '';
    public string $track_tag = '';
    public $track_file;
    public array $tracks = [];
    public array $tags = [];
    public string $tagFilter = '';

    // Credentials
    public array $djs = [];
    public string $newDj = '';
    public array $credentials = [];
    public ?string $generatedPassword = null;
    public ?string $generatedMount = null;

    public function mount(): void
    {
        $this->stream_mode = Setting::get('stream_mode', StreamManager::MODE_EXTERNAL);
        $this->external_stream_url = Setting::get('external_stream_url', '');
        $this->selfhosted_mount = Setting::get('selfhosted_mount', '/live');
        $this->kick_slug = Setting::get('kick_slug', '');
        $this->kick_enabled = (bool) Setting::get('kick_enabled', true);
        $this->chat_enabled = (bool) Setting::get('chat_enabled', true);
        $this->chat_killswitch = (bool) Setting::get('chat_killswitch', false);
        $this->station_timezone = Setting::get('station_timezone', 'America/New_York');
        $this->default_visualizer = Setting::get('default_visualizer', 'spectrum');

        $this->loadTracks();
        $this->djs = DjProfile::orderBy('stage_name')->get()->map(fn ($d) => ['id' => $d->id, 'name' => $d->stage_name])->all();
        $this->loadCredentials();
    }

    private function loadTracks(): void
    {
        $this->tracks = AutodjTrack::when($this->tagFilter, fn ($q) => $q->where('playlist_tag', $this->tagFilter))
            ->latest()->limit(100)->get()
            ->map(fn ($t) => [
                'id' => $t->id, 'title' => $t->title, 'artist' => $t->artist,
                'tag' => $t->playlist_tag, 'duration' => $t->duration,
            ])->all();
        $this->tags = AutodjTrack::whereNotNull('playlist_tag')->distinct()->pluck('playlist_tag')->all();
    }

    private function loadCredentials(): void
    {
        $this->credentials = StreamCredential::with('djProfile')->latest()->limit(50)->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'dj' => $c->djProfile?->stage_name,
                'mount' => $c->mount,
                'username' => $c->username,
                'active' => (bool) $c->is_active,
            ])->all();
    }

    public function saveSettings(): void
    {
        Setting::put('stream_mode', $this->stream_mode, 'stream');
        Setting::put('external_stream_url', $this->external_stream_url, 'stream');
        Setting::put('selfhosted_mount', $this->selfhosted_mount, 'stream');
        Setting::put('kick_slug', $this->kick_slug, 'stream');
        Setting::put('kick_enabled', $this->kick_enabled, 'stream');
        Setting::put('chat_enabled', $this->chat_enabled, 'stream');
        Setting::put('chat_killswitch', $this->chat_killswitch, 'stream');
        Setting::put('station_timezone', $this->station_timezone, 'general');
        Setting::put('default_visualizer', $this->default_visualizer, 'player');
        Setting::put('station_name', 'Move Da House', 'general');

        $this->dispatch('toast', message: 'Stream settings saved.');
    }

    public function addTrack(): void
    {
        $this->validate([
            'track_title' => 'required|string|max:255',
            'track_artist' => 'nullable|string|max:255',
            'track_tag' => 'nullable|string|max:60',
            'track_file' => 'required|file|mimes:mp3,wav,ogg,aac,m4a|max:204800', // 200MB dev limit; chunked upload handles more
        ]);

        $path = $this->track_file->store('autodj', 'local');
        $duration = $this->probeDuration($this->track_file->getRealPath());

        AutodjTrack::create([
            'title' => $this->track_title,
            'artist' => $this->track_artist,
            'file_path' => $path,
            'duration' => $duration,
            'playlist_tag' => $this->track_tag ?: null,
        ]);

        $this->reset(['track_title', 'track_artist', 'track_tag', 'track_file']);
        $this->loadTracks();
    }

    public function deleteTrack(int $id): void
    {
        $track = AutodjTrack::find($id);
        if ($track) {
            \Illuminate\Support\Facades\Storage::disk('local')->delete($track->file_path);
            $track->delete();
            $this->loadTracks();
        }
    }

    public function generateCredential(): void
    {
        $this->validate(['newDj' => 'required|integer|exists:dj_profiles,id']);
        $dj = DjProfile::findOrFail((int) $this->newDj);
        $result = StreamCredential::generateFor($dj);
        $this->generatedPassword = $result['plaintext'];
        $this->generatedMount = $result['credential']->mount;
        $this->loadCredentials();
    }

    public function toggleCredential(int $id): void
    {
        $c = StreamCredential::find($id);
        if ($c) {
            $c->update(['is_active' => ! $c->is_active]);
            $this->loadCredentials();
        }
    }

    public function deleteCredential(int $id): void
    {
        StreamCredential::find($id)?->delete();
        $this->loadCredentials();
    }

    private function probeDuration(?string $path): int
    {
        if (! $path || ! is_executable('/usr/bin/ffprobe') && ! is_executable('/usr/local/bin/ffprobe')) {
            // crude WAV duration fallback
            if ($path && str_ends_with(strtolower($path), '.wav') && ($size = @filesize($path))) {
                $fh = fopen($path, 'rb');
                fread($fh, 44);
                $data = unpack('V', fread($fh, 4))[1];
                fclose($fh);

                return $data ? (int) round($data / 176400) : 0; // 44.1kHz 16-bit stereo approx
            }

            return 0;
        }
        $ffprobe = is_executable('/usr/bin/ffprobe') ? '/usr/bin/ffprobe' : '/usr/local/bin/ffprobe';
        $out = @shell_exec("{$ffprobe} -v quiet -show_entries format=duration -of csv=p=0 " . escapeshellarg($path) . ' 2>/dev/null');

        return $out ? (int) round((float) trim($out)) : 0;
    }
};
?>

<div>
    @include('partials.page-header', [
        'title' => 'Stream & Broadcast Hub',
        'subtitle' => 'Hybrid streaming: external relay or self-hosted Icecast2 + Liquidsoap.',
        'crumb' => 'Admin > Stream',
    ])

    <div class="mx-auto max-w-5xl px-4 pb-16 pt-8 sm:px-6 lg:px-8">
    <div class="mt-8 grid gap-6 lg:grid-cols-2">
        {{-- Source config --}}
        <div class="card p-5">
            <h2 class="font-display text-lg font-bold text-white">Broadcast Source</h2>
            <div class="mt-4 space-y-4">
                <div>
                    <label class="label">Stream mode</label>
                    <select wire:model="stream_mode" class="input">
                        <option value="external">External relay (internet-radio.com / Shoutcast / Icecast)</option>
                        <option value="selfhosted">Self-hosted (Icecast2 + Liquidsoap)</option>
                    </select>
                </div>
                @if ($stream_mode === 'external')
                    <div>
                        <label class="label">External stream URL</label>
                        <input wire:model="external_stream_url" class="input" placeholder="https://listen.internetradio.com/…/stream" />
                        <p class="mt-1 text-[11px] text-zinc-600">Plays through the CORS-safe proxy at <code>/stream/proxy</code>.</p>
                    </div>
                @else
                    <div>
                        <label class="label">Self-hosted mount</label>
                        <input wire:model="selfhosted_mount" class="input" placeholder="/live" />
                        <p class="mt-1 text-[11px] text-zinc-600">Served at <code>{{ rtrim(config('app.url'), '/') }}/stream{{ $selfhosted_mount }}</code></p>
                    </div>
                @endif

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label">Kick.com channel slug</label>
                        <input wire:model="kick_slug" class="input" placeholder="movedahouse" />
                    </div>
                    <div class="flex items-end gap-4 pb-1">
                        <label class="flex items-center gap-2 text-sm text-zinc-300"><input type="checkbox" wire:model="kick_enabled" class="accent-neon-500" /> Kick embed enabled</label>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label">Station timezone</label>
                        <input wire:model="station_timezone" class="input" placeholder="America/New_York" />
                    </div>
                    <div>
                        <label class="label">Default visualizer</label>
                        <select wire:model="default_visualizer" class="input">
                            <option value="spectrum">Spectrum</option>
                            <option value="waveform">Waveform</option>
                            <option value="pulse">Pulse</option>
                            <option value="bars">Bars</option>
                        </select>
                    </div>
                </div>

                <div class="flex flex-wrap gap-6 border-t border-ink-700 pt-4">
                    <label class="flex items-center gap-2 text-sm text-zinc-300"><input type="checkbox" wire:model="chat_enabled" class="accent-neon-500" /> Chat enabled</label>
                    <label class="flex items-center gap-2 text-sm text-red-300"><input type="checkbox" wire:model="chat_killswitch" class="accent-red-500" /> Chat killswitch (force closed)</label>
                </div>

                <button wire:click="saveSettings" class="btn-primary">Save Stream Settings</button>
            </div>
        </div>

        {{-- DJ stream credentials --}}
        <div class="card p-5">
            <h2 class="font-display text-lg font-bold text-white">DJ Mount Credentials</h2>
            <p class="mt-1 text-xs text-zinc-500">Point Mixxx/Serato/Traktor/Rekordbox at <code class="text-neon-300">icecast://HOST:PORT{{ $selfhosted_mount }}</code> (self-hosted mode).</p>

            @if ($generatedPassword)
                <div class="mt-4 rounded-lg border border-emerald-500/40 bg-emerald-500/10 p-3 text-sm">
                    <div class="font-semibold text-emerald-300">New credential — save this password now:</div>
                    <div class="mt-1 font-mono text-xs text-zinc-200">Mount: {{ $generatedMount }} · Password: <span class="text-emerald-300">{{ $generatedPassword }}</span></div>
                </div>
            @endif

            <div class="mt-4 flex gap-2">
                <select wire:model="newDj" class="input !w-auto flex-1">
                    <option value="">Generate for DJ…</option>
                    @foreach ($djs as $d)
                        <option value="{{ $d['id'] }}">{{ $d['name'] }}</option>
                    @endforeach
                </select>
                <button wire:click="generateCredential" wire:confirm="Generate new stream credentials for this DJ?" class="btn-ghost">Generate</button>
            </div>

            <div class="mt-4 max-h-64 space-y-2 overflow-y-auto">
                @forelse ($credentials as $c)
                    <div class="flex items-center justify-between rounded-lg border border-ink-700 bg-ink-850 px-3 py-2 text-sm">
                        <div>
                            <span class="font-semibold text-white">{{ $c['dj'] }}</span>
                            <span class="ml-2 font-mono text-xs text-neon-300">{{ $c['mount'] }}</span>
                            <span class="ml-2 text-[11px] text-zinc-500">user: {{ $c['username'] }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="badge {{ $c['active'] ? 'bg-emerald-500/15 text-emerald-400' : 'bg-zinc-700 text-zinc-500' }}">{{ $c['active'] ? 'active' : 'off' }}</span>
                            <button wire:click="toggleCredential({{ $c['id'] }})" class="btn-ghost !px-2 !py-1 text-[11px]">{{ $c['active'] ? 'Disable' : 'Enable' }}</button>
                            <button wire:click="deleteCredential({{ $c['id'] }})" class="btn-danger !px-2 !py-1 text-[11px]">✕</button>
                        </div>
                    </div>
                @empty
                    <div class="py-4 text-center text-sm text-zinc-600">No DJ credentials yet.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- AutoDJ playlist --}}
    <div class="card mt-6 p-5">
        <div class="flex items-center justify-between">
            <h2 class="font-display text-lg font-bold text-white">AutoDJ Fallback Playlist</h2>
            <select wire:model.live="tagFilter" class="input !w-auto !py-1.5 text-xs">
                <option value="">All tags</option>
                @foreach ($tags as $tag)
                    <option value="{{ $tag }}">{{ $tag }}</option>
                @endforeach
            </select>
        </div>

        <form wire:submit="addTrack" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <input wire:model="track_title" placeholder="Title *" class="input" />
            <input wire:model="track_artist" placeholder="Artist" class="input" />
            <input wire:model="track_tag" placeholder="Playlist tag" class="input" />
            <input type="file" wire:model="track_file" accept="audio/*" class="input !py-1.5 text-xs" />
            <button type="submit" class="btn-primary" wire:loading.attr="disabled" wire:target="track_file,addTrack">Add Track</button>
        </form>
        <div wire:loading wire:target="track_file" class="mt-2 text-xs text-neon-300">Uploading (chunked)…</div>
        @error('track_file') <div class="mt-2 text-xs text-red-400">{{ $message }}</div> @enderror
        @error('track_title') <div class="mt-2 text-xs text-red-400">{{ $message }}</div> @enderror

        <div class="mt-4 max-h-80 space-y-1.5 overflow-y-auto">
            @forelse ($tracks as $t)
                <div class="flex items-center justify-between rounded-lg border border-ink-700 bg-ink-850 px-3 py-2 text-sm">
                    <div class="min-w-0">
                        <span class="font-semibold text-white">{{ $t['title'] }}</span>
                        <span class="ml-2 text-xs text-zinc-500">{{ $t['artist'] }}</span>
                        @if ($t['tag'])<span class="badge ml-2 bg-ink-700 text-zinc-400">{{ $t['tag'] }}</span>@endif
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-[11px] text-zinc-600">{{ $t['duration'] ? gmdate('H:i:s', $t['duration']) : '—' }}</span>
                        <button wire:click="deleteTrack({{ $t['id'] }})" wire:confirm="Delete this track?" class="text-red-400 hover:text-red-300">✕</button>
                    </div>
                </div>
            @empty
                <div class="py-4 text-center text-sm text-zinc-600">No AutoDJ tracks uploaded yet.</div>
            @endforelse
        </div>
    </div>
    </div>
</div>
