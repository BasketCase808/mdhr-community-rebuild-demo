<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $search = '';
    public ?int $editId = null;

    // create/edit form
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $role = 'user';

    public array $roles = ['admin', 'user', 'djuser', 'moderator'];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function users()
    {
        return User::query()
            ->when($this->search, fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$this->search}%")->orWhere('email', 'like', "%{$this->search}%")))
            ->with('djProfile')
            ->orderBy('name')
            ->paginate(15);
    }

    public function loadForm(?User $user = null): void
    {
        $this->editId = $user?->id;
        $this->name = $user?->name ?? '';
        $this->email = $user?->email ?? '';
        $this->password = '';
        $this->role = $user?->role ?? 'user';
        $this->resetValidation();
    }

    public function resetForm(): void
    {
        $this->editId = null;
        $this->reset(['name', 'email', 'password', 'role']);
        $this->role = 'user';
        $this->resetValidation();
    }

    public function save(): void
    {
        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email'.($this->editId ? ','.$this->editId : ''),
            'role' => 'required|in:'.implode(',', $this->roles),
        ];
        $rules['password'] = $this->editId ? 'nullable|string|min:8' : 'required|string|min:8';

        $this->validate($rules);

        $data = [
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
        ];
        if ($this->password !== '') {
            $data['password'] = Hash::make($this->password);
        }

        if ($this->editId) {
            $user = User::findOrFail($this->editId);
            // Don't let an admin lock themselves out of the admin panel.
            if ($user->id === auth()->id() && ! in_array($this->role, ['admin', 'moderator'], true)) {
                $this->addError('role', 'You cannot remove your own admin access.');

                return;
            }
            $user->update($data);
        } else {
            $data['password'] = Hash::make($this->password);
            User::create($data);
        }

        $this->resetForm();
    }

    public function quickRole(int $userId, string $role): void
    {
        if (! in_array($role, $this->roles, true)) {
            return;
        }
        if ($userId === auth()->id() && ! in_array($role, ['admin', 'moderator'], true)) {
            return;
        }
        User::whereKey($userId)->update(['role' => $role]);
    }

    public function delete(int $userId): void
    {
        if ($userId === auth()->id()) {
            return;
        }
        User::find($userId)?->delete();
    }
};
?>

<div>
    @include('partials.page-header', [
        'title' => 'User Management',
        'subtitle' => 'Accounts, roles and DJ access — admin, user and djuser.',
        'crumb' => 'Admin > Users',
    ])

    <div class="mx-auto max-w-6xl px-4 pb-16 pt-8 sm:px-6 lg:px-8">

    <div class="mt-8 grid gap-6 lg:grid-cols-3">
        {{-- Create / edit form --}}
        <div class="card h-fit p-5">
            <h2 class="font-display text-lg font-bold text-white">{{ $editId ? 'Edit User' : 'Add User' }}</h2>
            <form wire:submit="save" class="mt-4 space-y-3">
                <div><label class="label">Name</label><input wire:model="name" class="input" /></div>
                @error('name') <div class="text-xs text-red-400">{{ $message }}</div> @enderror
                <div><label class="label">Email</label><input wire:model="email" type="email" class="input" /></div>
                @error('email') <div class="text-xs text-red-400">{{ $message }}</div> @enderror
                <div>
                    <label class="label">Role</label>
                    <select wire:model="role" class="input">
                        <option value="user">User</option>
                        <option value="djuser">DJ User</option>
                        <option value="admin">Admin</option>
                        <option value="moderator">Moderator</option>
                    </select>
                    @error('role') <div class="text-xs text-red-400">{{ $message }}</div> @enderror
                    <p class="mt-1 text-[11px] text-zinc-600">DJ Users are directed to the DJ Dashboard on login.</p>
                </div>
                <div>
                    <label class="label">{{ $editId ? 'New password (blank = keep)' : 'Password' }}</label>
                    <input wire:model="password" type="password" class="input" autocomplete="new-password" />
                    @error('password') <div class="text-xs text-red-400">{{ $message }}</div> @enderror
                </div>
                <div class="flex gap-2 pt-2">
                    <button type="submit" class="btn-primary flex-1" wire:loading.attr="disabled">{{ $editId ? 'Update User' : 'Create User' }}</button>
                    @if ($editId)<button type="button" wire:click="resetForm" class="btn-ghost">Cancel</button>@endif
                </div>
            </form>
        </div>

        {{-- Users table --}}
        <div class="card overflow-hidden lg:col-span-2">
            <div class="border-b border-ink-700 px-4 py-3">
                <input wire:model.live.debounce.300ms="search" placeholder="Search name or email…" class="input !py-1.5 text-xs" />
            </div>
            <table class="w-full text-sm">
                <thead class="bg-ink-900 text-left text-[11px] uppercase tracking-wider text-zinc-500">
                    <tr><th class="px-4 py-3">User</th><th class="px-4 py-3">Role</th><th class="px-4 py-3">DJ Profile</th><th class="px-4 py-3"></th></tr>
                </thead>
                <tbody class="divide-y divide-ink-700">
                    @forelse ($this->users as $u)
                        <tr class="hover:bg-ink-850/60">
                            <td class="px-4 py-3">
                                <div class="font-semibold text-white">{{ $u->name }}{{ $u->id === auth()->id() ? ' (you)' : '' }}</div>
                                <div class="text-xs text-zinc-500">{{ $u->email }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <select
                                    wire:change="quickRole({{ $u->id }}, $event.target.value)"
                                    class="input !w-auto !px-2 !py-1 text-[11px] uppercase"
                                    @disabled($u->id === auth()->id())
                                >
                                    @foreach (collect($roles)->push($u->role)->unique() as $r)
                                        <option value="{{ $r }}" @selected($u->role === $r)>{{ $r }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                @if ($u->djProfile)
                                    <a href="{{ route('djs.show', $u->djProfile->slug) }}" wire:navigate class="text-neon-400 hover:underline">{{ $u->djProfile->stage_name }}</a>
                                @elseif (in_array($u->role, ['djuser', 'dj']))
                                    <span class="text-amber-400">No profile linked</span>
                                @else
                                    <span class="text-zinc-600">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <button wire:click="loadForm({{ $u->id }})" class="text-xs text-neon-400 hover:underline">Edit</button>
                                <button wire:click="delete({{ $u->id }})" wire:confirm="Delete {{ $u->name }}? This cannot be undone." class="ml-3 text-xs text-red-400 hover:underline" @disabled($u->id === auth()->id())>Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-zinc-600">No users found.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="border-t border-ink-700 px-4 py-3">{{ $this->users->links() }}</div>
        </div>
    </div>
    </div>
</div>
