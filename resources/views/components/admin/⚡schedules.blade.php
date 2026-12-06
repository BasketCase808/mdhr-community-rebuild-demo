<?php

use App\Models\DjProfile;
use App\Models\Schedule;
use Livewire\Component;

new class extends Component
{
    public array $entries = [];
    public array $djs = [];

    // Form
    public ?int $editId = null;
    public string $show_title = '';
    public string $dj_profile_id = '';
    public int $day_of_week = 5;
    public string $start_time = '22:00';
    public string $end_time = '02:00';
    public string $specific_date = '';
    public bool $is_autodj = false;

    public function mount(): void
    {
        $this->load();
        $this->djs = DjProfile::orderBy('stage_name')->get()->map(fn ($d) => ['id' => $d->id, 'name' => $d->stage_name])->all();
    }

    private function load(): void
    {
        $this->entries = Schedule::with('djProfile')->orderBy('day_of_week')->orderBy('start_time')->get()
            ->map(fn ($s) => [
                'id' => $s->id,
                'title' => $s->show_title,
                'dj' => $s->djProfile?->stage_name ?? '—',
                'dj_id' => $s->dj_profile_id,
                'day' => $s->specific_date ? $s->specific_date->format('D M j') : ucfirst(\Carbon\Carbon::create()->startOfWeek(\Carbon\Carbon::SUNDAY)->addDays((int) $s->day_of_week)->format('l')),
                'day_of_week' => (int) $s->day_of_week,
                'start' => substr((string) $s->start_time, 0, 5),
                'end' => substr((string) $s->end_time, 0, 5),
                'specific_date' => $s->specific_date?->format('Y-m-d'),
                'is_autodj' => (bool) $s->is_autodj,
            ])->all();
    }

    public function edit(int $id): void
    {
        $s = Schedule::findOrFail($id);
        $this->editId = $s->id;
        $this->show_title = $s->show_title;
        $this->dj_profile_id = (string) ($s->dj_profile_id ?? '');
        $this->day_of_week = (int) $s->day_of_week;
        $this->start_time = substr((string) $s->start_time, 0, 5);
        $this->end_time = substr((string) $s->end_time, 0, 5);
        $this->specific_date = $s->specific_date?->format('Y-m-d') ?? '';
        $this->is_autodj = (bool) $s->is_autodj;
    }

    public function resetForm(): void
    {
        $this->editId = null;
        $this->reset(['show_title', 'dj_profile_id', 'specific_date']);
        $this->is_autodj = false;
        $this->day_of_week = 5;
        $this->start_time = '22:00';
        $this->end_time = '02:00';
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->validate([
            'show_title' => 'required|string|max:255',
            'dj_profile_id' => 'nullable|integer|exists:dj_profiles,id',
            'day_of_week' => 'required|integer|min:0|max:6',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
            'specific_date' => 'nullable|date',
        ]);

        $data = [
            'show_title' => $this->show_title,
            'dj_profile_id' => $this->dj_profile_id ?: null,
            'day_of_week' => $this->day_of_week,
            'start_time' => $this->start_time.':00',
            'end_time' => $this->end_time.':00',
            'specific_date' => $this->specific_date ?: null,
            'is_autodj' => $this->is_autodj,
        ];

        if ($this->editId) {
            Schedule::findOrFail($this->editId)->update($data);
        } else {
            Schedule::create($data);
        }

        \Illuminate\Support\Facades\Cache::forget('schedule_context');
        $this->resetForm();
        $this->load();
    }

    public function delete(int $id): void
    {
        Schedule::find($id)?->delete();
        \Illuminate\Support\Facades\Cache::forget('schedule_context');
        $this->load();
    }
};
?>

<div>
    @include('partials.page-header', [
        'title' => 'Schedule Manager',
        'subtitle' => 'Times are station-local ('.\App\Models\Schedule::stationTimezone().'). Overnight shows (end < start) roll past midnight.',
        'crumb' => 'Admin > Schedules',
    ])

    <div class="mx-auto max-w-6xl px-4 pb-16 pt-8 sm:px-6 lg:px-8">

    <div class="mt-8 grid gap-6 lg:grid-cols-3">
        {{-- Entry form --}}
        <div class="card h-fit p-5">
            <h2 class="font-display text-lg font-bold text-white">{{ $editId ? 'Edit Show' : 'Add Show' }}</h2>
            <form wire:submit="save" class="mt-4 space-y-3">
                <div>
                    <label class="label">Show title</label>
                    <input wire:model="show_title" class="input" placeholder="Late Night Warehouse" />
                    @error('show_title') <div class="mt-1 text-xs text-red-400">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="label">DJ</label>
                    <select wire:model="dj_profile_id" class="input">
                        <option value="">— AutoDJ / unassigned —</option>
                        @foreach ($djs as $d)
                            <option value="{{ $d['id'] }}">{{ $d['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Specific date (optional — overrides weekday)</label>
                    <input type="date" wire:model="specific_date" class="input" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="label">Weekday</label>
                        <select wire:model="day_of_week" class="input" @disabled($specific_date)>
                            @foreach (['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'] as $i => $name)
                                <option value="{{ $i }}">{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label">AutoDJ block</label>
                        <label class="mt-2 flex items-center gap-2 text-sm text-zinc-300"><input type="checkbox" wire:model="is_autodj" class="accent-neon-500" /> Fallback block</label>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="label">Start</label>
                        <input type="time" wire:model="start_time" class="input" />
                    </div>
                    <div>
                        <label class="label">End</label>
                        <input type="time" wire:model="end_time" class="input" />
                    </div>
                </div>
                <div class="flex gap-2 pt-2">
                    <button type="submit" class="btn-primary flex-1">{{ $editId ? 'Update' : 'Add' }}</button>
                    @if ($editId)
                        <button type="button" wire:click="resetForm" class="btn-ghost">Cancel</button>
                    @endif
                </div>
            </form>
        </div>

        {{-- Entries table --}}
        <div class="card overflow-hidden lg:col-span-2">
            <div class="max-h-[36rem] overflow-y-auto">
                <table class="w-full text-sm">
                    <thead class="sticky top-0 bg-ink-900 text-left text-[11px] uppercase tracking-wider text-zinc-500">
                        <tr>
                            <th class="px-4 py-3">Show</th>
                            <th class="px-4 py-3">Day / Date</th>
                            <th class="px-4 py-3">Time</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink-700">
                        @forelse ($entries as $e)
                            <tr class="hover:bg-ink-850/60">
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-white">{{ $e['title'] }}</div>
                                    <div class="text-xs text-zinc-500">{{ $e['dj'] }}{{ $e['is_autodj'] ? ' · AutoDJ' : '' }}</div>
                                </td>
                                <td class="px-4 py-3 text-zinc-400">{{ $e['day'] }}</td>
                                <td class="px-4 py-3 font-mono text-xs text-neon-300">{{ $e['start'] }}–{{ $e['end'] }}</td>
                                <td class="px-4 py-3 text-right">
                                    <button wire:click="edit({{ $e['id'] }})" class="text-xs text-neon-400 hover:underline">Edit</button>
                                    <button wire:click="delete({{ $e['id'] }})" wire:confirm="Delete this schedule entry?" class="ml-3 text-xs text-red-400 hover:underline">Delete</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-zinc-600">No schedule entries yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    </div>
</div>
