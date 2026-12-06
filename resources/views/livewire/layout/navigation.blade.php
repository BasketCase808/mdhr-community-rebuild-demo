<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

<nav x-data="{ open: false }" class="sticky top-0 z-40 border-b border-ink-700/70 bg-ink-950/85 backdrop-blur-md">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
        <div class="flex items-center gap-8">
            <a href="{{ route('home') }}" wire:navigate class="font-display text-lg font-bold tracking-tight">
                <span class="text-neon-400">MOVE DA</span> <span class="text-pulse-400">HOUSE</span>
            </a>

            <div class="hidden items-center gap-1 md:flex">
                <a href="{{ route('home') }}" wire:navigate @class([
                    'rounded-lg px-3 py-2 text-sm font-medium transition',
                    'bg-ink-800 text-neon-300' => request()->routeIs('home'),
                    'text-zinc-400 hover:text-white' => ! request()->routeIs('home'),
                ])>Live</a>
                <a href="{{ route('schedules') }}" wire:navigate @class([
                    'rounded-lg px-3 py-2 text-sm font-medium transition',
                    'bg-ink-800 text-neon-300' => request()->routeIs('schedules'),
                    'text-zinc-400 hover:text-white' => ! request()->routeIs('schedules'),
                ])>Schedules</a>
                <a href="{{ route('djs') }}" wire:navigate @class([
                    'rounded-lg px-3 py-2 text-sm font-medium transition',
                    'bg-ink-800 text-neon-300' => request()->routeIs('djs*'),
                    'text-zinc-400 hover:text-white' => ! request()->routeIs('djs*'),
                ])>DJs</a>
                <a href="{{ route('recorded-shows') }}" wire:navigate @class([
                    'rounded-lg px-3 py-2 text-sm font-medium transition',
                    'bg-ink-800 text-neon-300' => request()->routeIs('recorded-shows'),
                    'text-zinc-400 hover:text-white' => ! request()->routeIs('recorded-shows'),
                ])>Recorded Shows</a>
                <a href="{{ route('chat') }}" wire:navigate @class([
                    'rounded-lg px-3 py-2 text-sm font-medium transition',
                    'bg-ink-800 text-neon-300' => request()->routeIs('chat'),
                    'text-zinc-400 hover:text-white' => ! request()->routeIs('chat'),
                ])>Chat</a>
            </div>
        </div>

        <div class="flex items-center gap-3">
            @auth
                @if (in_array(auth()->user()->role, ['admin', 'moderator']))
                    <a href="{{ route('admin.dashboard') }}" wire:navigate class="btn-ghost hidden !py-1.5 text-xs sm:inline-flex">Admin</a>
                @elseif (auth()->user()->role === 'dj')
                    <a href="{{ route('dj.portal') }}" wire:navigate class="btn-ghost hidden !py-1.5 text-xs sm:inline-flex">DJ Portal</a>
                @endif
                <a href="{{ route('profile') }}" wire:navigate class="hidden text-sm text-zinc-400 hover:text-white sm:block">Profile</a>
                <button wire:click="logout" class="btn-ghost !py-1.5 text-xs">Log out</button>
            @else
                <a href="{{ route('login') }}" wire:navigate class="btn-ghost !py-1.5 text-xs">Log in</a>
                <a href="{{ route('register') }}" wire:navigate class="btn-primary !py-1.5 text-xs">Join</a>
            @endauth

            <button @click="open = !open" class="btn-ghost !px-2 !py-1.5 md:hidden">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        </div>
    </div>

    <div x-show="open" x-transition class="border-t border-ink-700/70 md:hidden" style="display:none">
        <div class="space-y-1 px-4 py-3">
            <a href="{{ route('home') }}" wire:navigate class="block rounded-lg px-3 py-2 text-sm text-zinc-300 hover:bg-ink-800">Live</a>
            <a href="{{ route('schedules') }}" wire:navigate class="block rounded-lg px-3 py-2 text-sm text-zinc-300 hover:bg-ink-800">Schedules</a>
            <a href="{{ route('djs') }}" wire:navigate class="block rounded-lg px-3 py-2 text-sm text-zinc-300 hover:bg-ink-800">DJs</a>
            <a href="{{ route('recorded-shows') }}" wire:navigate class="block rounded-lg px-3 py-2 text-sm text-zinc-300 hover:bg-ink-800">Recorded Shows</a>
            <a href="{{ route('chat') }}" wire:navigate class="block rounded-lg px-3 py-2 text-sm text-zinc-300 hover:bg-ink-800">Chat</a>
        </div>
    </div>
</nav>
