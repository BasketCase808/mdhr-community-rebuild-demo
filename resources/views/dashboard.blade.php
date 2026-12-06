<x-app-layout>
    <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8">
        <h1 class="font-display text-3xl font-black text-white">Dashboard</h1>
        <p class="mt-1 text-sm text-zinc-500">Welcome back{{ auth()->user() ? ', '.auth()->user()->name : '' }}.</p>

        <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <a href="{{ route('home') }}" wire:navigate class="card group p-5 transition hover:border-neon-500/50">
                <div class="font-display font-bold text-white group-hover:text-neon-300">Station</div>
                <p class="mt-1 text-sm text-zinc-500">Back to the live room.</p>
            </a>
            @if (in_array(auth()->user()->role ?? '', ['admin', 'moderator']))
                <a href="{{ route('admin.dashboard') }}" wire:navigate class="card group p-5 transition hover:border-neon-500/50">
                    <div class="font-display font-bold text-white group-hover:text-neon-300">Admin Panel</div>
                    <p class="mt-1 text-sm text-zinc-500">Streams, schedules, roster, chat.</p>
                </a>
            @endif
            @if (in_array(auth()->user()->role ?? '', ['dj', 'admin', 'moderator']))
                <a href="{{ route('dj.portal') }}" wire:navigate class="card group p-5 transition hover:border-neon-500/50">
                    <div class="font-display font-bold text-white group-hover:text-neon-300">DJ Portal</div>
                    <p class="mt-1 text-sm text-zinc-500">Slots, mixes, track requests.</p>
                </a>
            @endif
            <a href="{{ route('chat') }}" wire:navigate class="card group p-5 transition hover:border-neon-500/50">
                <div class="font-display font-bold text-white group-hover:text-neon-300">Chatroom</div>
                <p class="mt-1 text-sm text-zinc-500">Join the conversation.</p>
            </a>
            <a href="{{ route('profile') }}" wire:navigate class="card group p-5 transition hover:border-neon-500/50">
                <div class="font-display font-bold text-white group-hover:text-neon-300">Profile</div>
                <p class="mt-1 text-sm text-zinc-500">Account settings.</p>
            </a>
        </div>
    </div>
</x-app-layout>
