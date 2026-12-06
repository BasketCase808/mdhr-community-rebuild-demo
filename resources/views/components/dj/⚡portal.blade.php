<?php

use App\Models\DjProfile;
use App\Models\RecordedShow;
use App\Models\Schedule;
use App\Models\ScheduleReminder;
use App\Models\StreamCredential;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public ?DjProfile $profile = null;
    public array $bookings = [];
    public array $requests = [];
    public array $mixes = [];
    public array $credentials = [];
    public array $reminders = [];
    public array $reminderShows = [];
    public int $remindMinutes = 15;

    // Profile editing
    public string $p_stage_name = '';
    public string $p_bio = '';
    public string $p_genres = '';
    public string $p_socials = '';
    public $p_avatar;

    // Mix upload
    public string $title = '';
    public string $description = '';
    public $audio_file;
    public $artwork_file;

    // Schedule booking form
    public ?int $editSlotId = null;
    public string $slot_title = '';
    public string $slot_day = '';
    public string $slot_date = '';
    public string $slot_start = '';
    public string $slot_end = '';

    public function mount(): void
    {
        $this->profile = DjProfile::where('user_id', auth()->id())->first();
        if (! $this->profile) {
            return;
        }
        $this->loadData();
        $this->initProfileForm();
        $this->loadReminders();
    }

    private function initProfileForm(): void
    {
        $this->p_stage_name = (string) $this->profile->stage_name;
        $this->p_bio = (string) $this->profile->bio;
        $this->p_genres = implode(', ', $this->profile->genres ?? []);
        $this->p_socials = $this->profile->socials_json
            ? json_encode($this->profile->socials_json, JSON_PRETTY_PRINT)
            : '';
    }

    private function loadReminders(): void
    {
        $this->reminders = ScheduleReminder::where('user_id', auth()->id())
            ->pluck('minutes_before', 'schedule_id')
            ->mapWithKeys(fn ($m, $id) => [(int) $id => (int) $m])
            ->all();

        // Next occurrence per own schedule, soonest first (max 6).
        $tz = Schedule::stationTimezone();
        $now = \Illuminate\Support\Carbon::now($tz);
        $occurrences = [];

        foreach ($this->profile->schedules()->get() as $s) {
            for ($i = 0; $i <= 14; $i++) {
                $date = $now->copy()->startOfDay()->addDays($i);
                if (! $s->appliesOn($date)) {
                    continue;
                }
                [$start] = $s->windowFor($date);
                if ($start->gt($now)) {
                    $occurrences[] = ['schedule' => $s, 'start' => $start];
                    break;
                }
            }
        }

        usort($occurrences, fn ($a, $b) => $a['start'] <=> $b['start']);

        $this->reminderShows = collect(array_slice($occurrences, 0, 6))->map(fn ($o) => [
            'schedule_id' => $o['schedule']->id,
            'title' => $o['schedule']->show_title,
            'when' => $o['start']->format('D j M · H:i'),
        ])->values()->all();
    }

    private function loadData(): void
    {
        $tz = Schedule::stationTimezone();
        $now = \Illuminate\Support\Carbon::now($tz);
        $today = $now->copy()->startOfDay();

        $this->bookings = $this->profile->schedules()
            ->orderBy('day_of_week')->orderBy('start_time')->limit(50)->get()
            ->map(fn ($s) => [
                'id' => $s->id,
                'title' => $s->show_title,
                'day' => $s->specific_date ? $s->specific_date->format('D M j') : ucfirst(\Carbon\Carbon::create()->startOfWeek(\Carbon\Carbon::SUNDAY)->addDays((int) $s->day_of_week)->format('l')),
                'date' => $s->specific_date?->toDateString(),
                'day_of_week' => (int) $s->day_of_week,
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

    public function saveProfile(): void
    {
        $this->validate([
            'p_stage_name' => 'required|string|max:255',
            'p_bio' => 'nullable|string|max:5000',
            'p_genres' => 'nullable|string|max:500',
            'p_socials' => 'nullable|json',
            'p_avatar' => 'nullable|image|max:4096',
        ]);

        $data = [
            'stage_name' => $this->p_stage_name,
            'bio' => $this->p_bio ?: null,
            'genres' => collect(explode(',', $this->p_genres))->map(fn ($g) => trim($g))->filter()->values()->all(),
            'socials_json' => $this->p_socials ? json_decode($this->p_socials, true) : null,
        ];
        if ($this->p_avatar) {
            $data['avatar_path'] = $this->p_avatar->store('avatars', 'public');
        }

        $this->profile->update($data);
        $this->p_avatar = null;
        $this->loadData();
    }

    public function resetSlotForm(): void
    {
        $this->editSlotId = null;
        $this->reset(['slot_title', 'slot_day', 'slot_date', 'slot_start', 'slot_end']);
        $this->resetValidation();
    }

    public function editSlot(int $id): void
    {
        $s = $this->profile->schedules()->findOrFail($id);
        $this->editSlotId = $s->id;
        $this->slot_title = $s->show_title;
        $this->slot_day = (string) $s->day_of_week;
        $this->slot_date = $s->specific_date?->toDateString() ?? '';
        $this->slot_start = substr((string) $s->start_time, 0, 5);
        $this->slot_end = substr((string) $s->end_time, 0, 5);
    }

    public function saveSlot(): void
    {
        $this->validate([
            'slot_title' => 'required|string|max:255',
            'slot_day' => 'required|integer|between:0,6',
            'slot_date' => 'nullable|date',
            'slot_start' => 'required|date_format:H:i',
            'slot_end' => 'required|date_format:H:i',
        ]);

        $data = [
            'dj_profile_id' => $this->profile->id,
            'show_title' => $this->slot_title,
            'day_of_week' => (int) $this->slot_day,
            'start_time' => $this->slot_start.':00',
            'end_time' => $this->slot_end.':00',
            'specific_date' => $this->slot_date ?: null,
        ];

        if ($this->editSlotId) {
            $this->profile->schedules()->findOrFail($this->editSlotId)->update($data);
        } else {
            Schedule::create($data);
        }

        $this->resetSlotForm();
        $this->loadData();
        $this->loadReminders();
    }

    public function deleteSlot(int $id): void
    {
        $s = $this->profile->schedules()->find($id);
        if ($s) {
            ScheduleReminder::where('schedule_id', $s->id)->delete();
            $s->delete();
            $this->loadData();
            $this->loadReminders();
        }
    }

    public function toggleReminder(int $scheduleId, int $minutes): string
    {
        $minutes = in_array($minutes, [5, 10, 15, 30, 60], true) ? $minutes : 15;

        $existing = ScheduleReminder::where('user_id', auth()->id())
            ->where('schedule_id', $scheduleId)
            ->first();

        if ($existing) {
            $existing->delete();

            return 'removed';
        }

        // Only allow reminders on own shows.
        if (! $this->profile->schedules()->whereKey($scheduleId)->exists()) {
            return 'denied';
        }

        ScheduleReminder::create([
            'user_id' => auth()->id(),
            'schedule_id' => $scheduleId,
            'minutes_before' => $minutes,
        ]);

        return 'added';
    }

    public function updateReminderMinutes(int $scheduleId, int $minutes): void
    {
        $minutes = in_array($minutes, [5, 10, 15, 30, 60], true) ? $minutes : 15;

        ScheduleReminder::where('user_id', auth()->id())
            ->where('schedule_id', $scheduleId)
            ->update(['minutes_before' => $minutes]);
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
    x-data="{
        reminders: @js($reminders),
        remindMins: 15,
        reminderOptions: [5, 10, 15, 30, 60],
        async toggleReminder(id) {
            const ok = await window.mdhPushEnsure();
            if (!ok) { alert('Push notifications are unavailable — please allow notification permission and try again.'); return; }
            const result = await this.$wire.toggleReminder(id, this.remindMins);
            if (result === 'added') this.reminders[id] = this.remindMins;
            else if (result === 'removed') delete this.reminders[id];
        },
        async updateReminderMinutes(id, minutes) {
            this.reminders[id] = minutes;
            await this.$wire.updateReminderMinutes(id, minutes);
        }
    }"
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

            {{-- Schedule booking management --}}
            <div class="card p-5">
                <h2 class="font-display text-lg font-bold text-white">Schedule &amp; Bookings</h2>
                <form wire:submit="saveSlot" class="mt-4 space-y-3">
                    <input wire:model="slot_title" placeholder="Show / slot title" class="input" />
                    @error('slot_title') <div class="text-xs text-red-400">{{ $message }}</div> @enderror
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="label">Day of week</label>
                            <select wire:model="slot_day" class="input">
                                <option value="">—</option>
                                @foreach (['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'] as $d => $name)
                                    <option value="{{ $d }}">{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="label">One-off date (optional)</label>
                            <input wire:model="slot_date" type="date" class="input" />
                        </div>
                    </div>
                    @error('slot_day') <div class="text-xs text-red-400">{{ $message }}</div> @enderror
                    @error('slot_date') <div class="text-xs text-red-400">{{ $message }}</div> @enderror
                    <div class="grid grid-cols-2 gap-2">
                        <div><label class="label">Start</label><input wire:model="slot_start" type="time" class="input" /></div>
                        <div><label class="label">End</label><input wire:model="slot_end" type="time" class="input" /></div>
                    </div>
                    @error('slot_start') <div class="text-xs text-red-400">{{ $message }}</div> @enderror
                    @error('slot_end') <div class="text-xs text-red-400">{{ $message }}</div> @enderror
                    <div class="flex gap-2 pt-1">
                        <button class="btn-primary flex-1" wire:loading.attr="disabled">{{ $editSlotId ? 'Update Slot' : 'Book Slot' }}</button>
                        @if ($editSlotId)<button type="button" wire:click="resetSlotForm" class="btn-ghost">Cancel</button>@endif
                    </div>
                </form>

                <div class="mt-4 max-h-64 space-y-2 overflow-y-auto">
                    @forelse ($bookings as $s)
                        <div class="flex items-center justify-between rounded-lg border border-ink-700 bg-ink-850 px-3 py-2 text-sm">
                            <div>
                                <div class="font-semibold text-white">{{ $s['title'] }}</div>
                                <div class="text-xs text-zinc-500">{{ $s['day'] }}@if ($s['date']) · one-off @endif</div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-xs text-neon-300">{{ $s['start'] }}–{{ $s['end'] }}</span>
                                <button wire:click="editSlot({{ $s['id'] }})" class="text-xs text-neon-400 hover:underline">Edit</button>
                                <button wire:click="deleteSlot({{ $s['id'] }})" wire:confirm="Delete this booking?" class="text-xs text-red-400 hover:underline">Del</button>
                            </div>
                        </div>
                    @empty
                        <div class="text-sm text-zinc-600">No bookings yet — book your first slot above.</div>
                    @endforelse
                </div>
            </div>

            {{-- Show push reminders --}}
            <div class="card p-5">
                <h2 class="font-display text-lg font-bold text-white">Show Reminders</h2>
                <p class="mt-1 text-xs text-zinc-500">Get a browser push notification before your upcoming shows.</p>
                <div class="mt-4 space-y-2">
                    @forelse ($reminderShows as $show)
                        <div class="flex items-center justify-between rounded-lg border border-ink-700 bg-ink-850 px-3 py-2 text-sm">
                            <div class="min-w-0">
                                <div class="truncate font-semibold text-white">{{ $show['title'] }}</div>
                                <div class="text-xs text-zinc-500">{{ $show['when'] }}</div>
                            </div>
                            <div class="flex shrink-0 items-center gap-1.5">
                                <button
                                    type="button"
                                    @click="toggleReminder({{ $show['schedule_id'] }})"
                                    class="flex h-6 w-6 items-center justify-center rounded transition"
                                    :class="reminders[{{ $show['schedule_id'] }}] ? 'bg-amber-400/15 text-amber-300' : 'text-zinc-600 hover:bg-ink-700 hover:text-zinc-300'"
                                    :title="reminders[{{ $show['schedule_id'] }}] ? 'Reminder set — click to remove' : 'Remind me before this show'"
                                >
                                    <svg class="h-3.5 w-3.5" :fill="reminders[{{ $show['schedule_id'] }}] ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 1 0-12 0v3.2a2 2 0 0 1-.6 1.4L4 17h5m6 0v1a3 3 0 1 1-6 0v-1m6 0H9"/></svg>
                                </button>
                                <span x-show="reminders[{{ $show['schedule_id'] }}]" x-cloak class="flex items-center gap-1 text-[10px] text-zinc-500">
                                    <span>in</span>
                                    <select @change="updateReminderMinutes({{ $show['schedule_id'] }}, parseInt($event.target.value))" class="input !w-auto !px-1 !py-0.5 text-[10px]">
                                        <template x-for="m in reminderOptions" :key="m">
                                            <option :value="m" :selected="reminders[{{ $show['schedule_id'] }}] === m" x-text="m + 'm'"></option>
                                        </template>
                                    </select>
                                    <span>push</span>
                                </span>
                            </div>
                        </div>
                    @empty
                        <div class="text-sm text-zinc-600">No upcoming shows — book a slot first.</div>
                    @endforelse
                </div>
            </div>

            {{-- Edit public profile --}}
            <div class="card p-5">
                <h2 class="font-display text-lg font-bold text-white">My Public Profile</h2>
                <form wire:submit="saveProfile" class="mt-4 space-y-3">
                    <div><label class="label">Stage name</label><input wire:model="p_stage_name" class="input" /></div>
                    @error('p_stage_name') <div class="text-xs text-red-400">{{ $message }}</div> @enderror
                    <div><label class="label">Bio</label><textarea wire:model="p_bio" rows="3" class="input"></textarea></div>
                    <div><label class="label">Genres (comma separated)</label><input wire:model="p_genres" class="input" placeholder="Techno, House, Disco" /></div>
                    <div>
                        <label class="label">Socials (JSON)</label>
                        <textarea wire:model="p_socials" rows="3" class="input font-mono text-xs" placeholder='{"instagram": "https://…"}'></textarea>
                        @error('p_socials') <div class="text-xs text-red-400">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="label">Avatar</label>
                        <input type="file" wire:model="p_avatar" accept="image/*" class="input !py-1.5 text-xs" />
                        <div wire:loading wire:target="p_avatar" class="mt-1 text-xs text-neon-300">Uploading…</div>
                        @error('p_avatar') <div class="text-xs text-red-400">{{ $message }}</div> @enderror
                    </div>
                    <button class="btn-primary w-full" wire:loading.attr="disabled">Save Profile</button>
                </form>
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
