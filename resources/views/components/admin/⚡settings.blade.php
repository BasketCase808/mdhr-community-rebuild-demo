<?php

use App\Models\LegacyRedirect;
use App\Models\Setting;
use Livewire\Component;

new class extends Component
{
    public string $station_name = 'Move Da House';
    public string $station_timezone = 'America/New_York';
    public string $default_visualizer = 'spectrum';
    public string $watermark = '';

    public array $redirects = [];
    public string $old_path = '';
    public string $new_path = '';
    public int $status_code = 301;

    public function mount(): void
    {
        $this->station_name = Setting::get('station_name', 'Move Da House');
        $this->station_timezone = Setting::get('station_timezone', 'America/New_York');
        $this->default_visualizer = Setting::get('default_visualizer', 'spectrum');
        $this->watermark = Setting::get('visualizer_watermark', '');
        $this->loadRedirects();
    }

    private function loadRedirects(): void
    {
        $this->redirects = LegacyRedirect::orderBy('old_path')->get()
            ->map(fn ($r) => ['id' => $r->id, 'old' => $r->old_path, 'new' => $r->new_path, 'code' => $r->status_code])->all();
    }

    public function saveGeneral(): void
    {
        Setting::put('station_name', $this->station_name, 'general');
        Setting::put('station_timezone', $this->station_timezone, 'general');
        Setting::put('default_visualizer', $this->default_visualizer, 'player');
        Setting::put('visualizer_watermark', $this->watermark, 'player');
        $this->dispatch('toast', message: 'Settings saved.');
    }

    public function addRedirect(): void
    {
        $this->validate([
            'old_path' => 'required|string|max:500',
            'new_path' => 'required|string|max:500',
            'status_code' => 'required|integer|in:301,302,307,308',
        ]);
        $old = '/'.ltrim($this->old_path, '/');
        LegacyRedirect::updateOrCreate(['old_path' => $old], ['new_path' => $this->new_path, 'status_code' => $this->status_code]);
        $this->reset(['old_path', 'new_path']);
        $this->status_code = 301;
        $this->loadRedirects();
    }

    public function deleteRedirect(int $id): void
    {
        LegacyRedirect::find($id)?->delete();
        $this->loadRedirects();
    }
};
?>

<div class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8">
    <h1 class="font-display text-3xl font-black text-white">Settings & Legacy Redirects</h1>

    <div class="mt-8 grid gap-6 lg:grid-cols-2">
        <div class="card p-5">
            <h2 class="font-display text-lg font-bold text-white">Station Defaults</h2>
            <form wire:submit="saveGeneral" class="mt-4 space-y-4">
                <div><label class="label">Station name</label><input wire:model="station_name" class="input" /></div>
                <div><label class="label">Station timezone</label><input wire:model="station_timezone" class="input" placeholder="America/New_York" /></div>
                <div>
                    <label class="label">Default visualizer</label>
                    <select wire:model="default_visualizer" class="input">
                        <option value="spectrum">Spectrum</option>
                        <option value="waveform">Waveform</option>
                        <option value="pulse">Pulse</option>
                        <option value="bars">Bars</option>
                    </select>
                </div>
                <div><label class="label">Visualizer watermark text</label><input wire:model="watermark" class="input" placeholder="MOVE DA HOUSE" /></div>
                <button class="btn-primary">Save</button>
            </form>
        </div>

        <div class="card p-5">
            <h2 class="font-display text-lg font-bold text-white">Legacy Redirects (301s)</h2>
            <p class="mt-1 text-xs text-zinc-500">Catch legacy <code>.php</code>/<code>.html</code> paths. The middleware matches with or without the extension.</p>
            <form wire:submit="addRedirect" class="mt-4 grid grid-cols-2 gap-2">
                <input wire:model="old_path" placeholder="/old-page.php" class="input font-mono text-xs" />
                <input wire:model="new_path" placeholder="/schedules" class="input font-mono text-xs" />
                <select wire:model="status_code" class="input">
                    <option value="301">301</option><option value="302">302</option>
                    <option value="307">307</option><option value="308">308</option>
                </select>
                <button class="btn-primary">Add</button>
            </form>
            @error('old_path') <div class="mt-1 text-xs text-red-400">{{ $message }}</div> @enderror

            <div class="mt-4 max-h-72 space-y-1.5 overflow-y-auto">
                @foreach ($redirects as $r)
                    <div class="flex items-center justify-between rounded-lg border border-ink-700 bg-ink-850 px-3 py-2 font-mono text-xs">
                        <span class="text-zinc-400">{{ $r['old'] }} <span class="text-zinc-600">→</span> <span class="text-neon-300">{{ $r['new'] }}</span> <span class="text-zinc-600">({{ $r['code'] }})</span></span>
                        <button wire:click="deleteRedirect({{ $r['id'] }})" class="text-red-400 hover:underline">✕</button>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
