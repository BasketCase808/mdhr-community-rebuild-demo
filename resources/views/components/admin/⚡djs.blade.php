<?php

use App\Models\DjProfile;
use App\Models\User;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public array $djs = [];
    public array $unclaimed = [];
    public ?int $editId = null;

    public string $stage_name = '';
    public string $slug = '';
    public string $bio = '';
    public string $genres = '';
    public string $socials = '';
    public bool $is_featured = false;
    public $avatar;
    public string $link_user = '';

    public function mount(): void
    {
        $this->load();
    }

    private function load(): void
    {
        $this->djs = DjProfile::with('user:id,name,email,role')->orderBy('stage_name')->get()
            ->map(fn ($d) => [
                'id' => $d->id,
                'name' => $d->stage_name,
                'slug' => $d->slug,
                'bio' => \Illuminate\Support\Str::limit($d->bio, 80),
                'genres' => implode(', ', $d->genres ?? []),
                'user' => $d->user ? "{$d->user->name} ({$d->user->role})" : null,
                'featured' => (bool) $d->is_featured,
                'avatar' => $d->avatar_path ? asset('storage/'.$d->avatar_path) : null,
            ])->all();

        // DJ-role accounts that don't yet have a profile linked.
        $this->unclaimed = User::whereIn('role', ['djuser', 'dj'])
            ->whereDoesntHave('djProfile')
            ->orderBy('name')
            ->get(['id', 'name', 'email'])
            ->map(fn ($u) => ['id' => $u->id, 'name' => $u->name, 'email' => $u->email])
            ->all();
    }

    public function claimAccount(int $userId): void
    {
        $user = User::findOrFail($userId);
        if ($user->djProfile) {
            return;
        }
        DjProfile::create([
            'user_id' => $user->id,
            'stage_name' => $user->name,
            'genres' => [],
        ]);
        $this->load();
    }

    public function edit(int $id): void
    {
        $d = DjProfile::findOrFail($id);
        $this->editId = $d->id;
        $this->stage_name = $d->stage_name;
        $this->slug = $d->slug;
        $this->bio = (string) $d->bio;
        $this->genres = implode(', ', $d->genres ?? []);
        $this->socials = json_encode($d->socials_json ?? [], JSON_PRETTY_PRINT);
        $this->is_featured = (bool) $d->is_featured;
        $this->link_user = (string) ($d->user_id ?? '');
    }

    public function resetForm(): void
    {
        $this->editId = null;
        $this->reset(['stage_name', 'slug', 'bio', 'genres', 'socials', 'avatar', 'link_user']);
        $this->is_featured = false;
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->validate([
            'stage_name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|alpha_dash',
            'bio' => 'nullable|string|max:5000',
            'genres' => 'nullable|string|max:500',
            'socials' => 'nullable|json',
            'avatar' => 'nullable|image|max:4096',
            'link_user' => 'nullable|integer|exists:users,id',
        ]);

        $avatarPath = null;
        if ($this->avatar) {
            $avatarPath = $this->avatar->store('avatars', 'public');
        }

        $data = [
            'stage_name' => $this->stage_name,
            'slug' => $this->slug ?: null,
            'bio' => $this->bio ?: null,
            'genres' => collect(explode(',', $this->genres))->map(fn ($g) => trim($g))->filter()->values()->all(),
            'socials_json' => $this->socials ? json_decode($this->socials, true) : null,
            'is_featured' => $this->is_featured,
            'user_id' => $this->link_user ?: null,
        ];
        if ($avatarPath) {
            $data['avatar_path'] = $avatarPath;
        }

        if ($this->editId) {
            DjProfile::findOrFail($this->editId)->update($data);
        } else {
            DjProfile::create($data);
        }

        $this->resetForm();
        $this->load();
    }

    public function delete(int $id): void
    {
        DjProfile::find($id)?->delete();
        $this->load();
    }
};
?>

<div>
    @include('partials.page-header', [
        'title' => 'DJ Roster',
        'subtitle' => 'Profiles shown on /djs. Link a user account to grant DJ portal access.',
        'crumb' => 'Admin > DJs',
    ])

    <div class="mx-auto max-w-6xl px-4 pb-16 pt-8 sm:px-6 lg:px-8">

    <div class="mt-8 grid gap-6 lg:grid-cols-3">
        <div class="card h-fit p-5">
            <h2 class="font-display text-lg font-bold text-white">{{ $editId ? 'Edit DJ' : 'Add DJ' }}</h2>
            <form wire:submit="save" class="mt-4 space-y-3">
                <div><label class="label">Stage name</label><input wire:model="stage_name" class="input" /></div>
                @error('stage_name') <div class="text-xs text-red-400">{{ $message }}</div> @enderror
                <div><label class="label">Slug (auto if blank)</label><input wire:model="slug" class="input" placeholder="dj-name" /></div>
                <div><label class="label">Bio</label><textarea wire:model="bio" rows="3" class="input"></textarea></div>
                <div><label class="label">Genres (comma separated)</label><input wire:model="genres" class="input" placeholder="Techno, House, Disco" /></div>
                <div>
                    <label class="label">Socials (JSON)</label>
                    <textarea wire:model="socials" rows="3" class="input font-mono text-xs" placeholder='{"instagram": "https://…"}'></textarea>
                    @error('socials') <div class="text-xs text-red-400">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="label">Link user account (DJ portal)</label>
                    <select wire:model="link_user" class="input">
                        <option value="">— none —</option>
                        @foreach (\App\Models\User::whereIn('role', ['djuser', 'dj', 'admin', 'moderator'])->orderBy('name')->get() as $u)
                            <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->role }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Avatar</label>
                    <input type="file" wire:model="avatar" accept="image/*" class="input !py-1.5 text-xs" />
                    <div wire:loading wire:target="avatar" class="mt-1 text-xs text-neon-300">Uploading…</div>
                    @error('avatar') <div class="text-xs text-red-400">{{ $message }}</div> @enderror
                </div>
                <label class="flex items-center gap-2 text-sm text-zinc-300"><input type="checkbox" wire:model="is_featured" class="accent-neon-500" /> Featured on homepage</label>
                <div class="flex gap-2 pt-2">
                    <button type="submit" class="btn-primary flex-1" wire:loading.attr="disabled">{{ $editId ? 'Update' : 'Add DJ' }}</button>
                    @if ($editId)<button type="button" wire:click="resetForm" class="btn-ghost">Cancel</button>@endif
                </div>
            </form>
        </div>

        <div class="card overflow-hidden lg:col-span-2">
            <table class="w-full text-sm">
                <thead class="bg-ink-900 text-left text-[11px] uppercase tracking-wider text-zinc-500">
                    <tr><th class="px-4 py-3">DJ</th><th class="px-4 py-3">Genres</th><th class="px-4 py-3">User</th><th class="px-4 py-3"></th></tr>
                </thead>
                <tbody class="divide-y divide-ink-700">
                    @forelse ($djs as $d)
                        <tr class="hover:bg-ink-850/60">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    @if ($d['avatar'])<img src="{{ $d['avatar'] }}" class="h-8 w-8 rounded-full object-cover" alt="" />@endif
                                    <div>
                                        <div class="font-semibold text-white">{{ $d['name'] }}{{ $d['featured'] ? ' ★' : '' }}</div>
                                        <div class="text-xs text-zinc-500">/{{ $d['slug'] }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs text-zinc-400">{{ $d['genres'] }}</td>
                            <td class="px-4 py-3 text-xs text-zinc-400">{{ $d['user'] ?? '—' }}</td>
                            <td class="px-4 py-3 text-right">
                                <button wire:click="edit({{ $d['id'] }})" class="text-xs text-neon-400 hover:underline">Edit</button>
                                <button wire:click="delete({{ $d['id'] }})" wire:confirm="Delete {{ $d['name'] }}?" class="ml-3 text-xs text-red-400 hover:underline">Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-zinc-600">No DJs yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- DJ accounts awaiting a profile --}}
    @if (count($unclaimed))
    <div class="card mt-6 overflow-hidden">
        <div class="border-b border-ink-700 px-4 py-3">
            <h2 class="font-display text-sm font-bold uppercase tracking-wider text-white">DJ Accounts Without Profiles</h2>
            <p class="mt-0.5 text-xs text-zinc-500">Users with the DJ role who haven't been linked to a public DJ profile yet.</p>
        </div>
        <table class="w-full text-sm">
            <tbody class="divide-y divide-ink-700">
                @foreach ($unclaimed as $u)
                    <tr class="hover:bg-ink-850/60">
                        <td class="px-4 py-3">
                            <div class="font-semibold text-white">{{ $u['name'] }}</div>
                            <div class="text-xs text-zinc-500">{{ $u['email'] }}</div>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <button wire:click="claimAccount({{ $u['id'] }})" class="text-xs text-neon-400 hover:underline">Create &amp; link profile</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
    </div>
</div>
