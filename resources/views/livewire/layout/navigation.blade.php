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

@php
    $links = [
        ['route' => 'home', 'label' => 'Live', 'match' => 'home'],
        ['route' => 'chat', 'label' => 'Chat Room', 'match' => 'chat'],
        ['route' => 'recorded-shows', 'label' => 'On Demand', 'match' => 'recorded-shows'],
        ['route' => 'schedules', 'label' => 'Schedule', 'match' => 'schedules'],
        ['route' => 'djs', 'label' => 'DJs', 'match' => 'djs*'],
        ['route' => 'social', 'label' => 'Social', 'match' => 'social'],
    ];
@endphp

<nav x-data="{ open: false }" class="sticky top-0 z-40 border-b-2 bg-(--mdh-nav-bg) backdrop-blur-md" style="border-color: var(--mdh-nav-border)">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
        <div class="flex items-center gap-8">
            <a href="{{ route('home') }}" wire:navigate class="flex items-center">
                <img src="{{ \App\Models\Setting::get('logo_nav', '/img/mdhlogo.gif') }}" alt="Move Da House" class="h-9 w-auto" />
            </a>

            <div class="hidden items-center gap-1 lg:flex">
                @foreach ($links as $link)
                    <a href="{{ route($link['route']) }}" wire:navigate @class([
                        'relative rounded-md px-3 py-2 text-xs font-bold uppercase tracking-[0.15em] transition',
                        'bg-(--mdh-nav-active-bg) text-(--mdh-nav-active-text) shadow-[inset_0_-2px_0_var(--mdh-nav-accent)]' => request()->routeIs($link['match']),
                        'text-(--mdh-nav-link) hover:bg-[#1a1a1a] hover:text-(--mdh-nav-link-hover)' => ! request()->routeIs($link['match']),
                    ])>{{ $link['label'] }}</a>
                @endforeach
            </div>
        </div>

        <div class="flex items-center gap-3">
            @auth
                @if (in_array(auth()->user()->role, ['admin', 'moderator']))
                    <a href="{{ route('admin.dashboard') }}" wire:navigate class="btn-ghost hidden !py-1.5 text-xs sm:inline-flex">Admin</a>
                @endif
                @if (in_array(auth()->user()->role, ['djuser', 'dj']))
                    <a href="{{ route('dj.portal') }}" wire:navigate class="btn-ghost hidden !py-1.5 text-xs sm:inline-flex">DJ Portal</a>
                @endif
                <a href="{{ route('profile') }}" wire:navigate class="hidden text-sm text-zinc-400 hover:text-white sm:block">Profile</a>
                <button wire:click="logout" class="btn-ghost !py-1.5 text-xs">Log out</button>
            @else
                <a href="{{ route('login') }}" wire:navigate class="btn-ghost !py-1.5 text-xs">Log in</a>
                <a href="{{ route('register') }}" wire:navigate class="btn-primary !py-1.5 text-xs">Join</a>
            @endauth

            <button @click="open = !open" class="btn-ghost !px-2 !py-1.5 lg:hidden">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        </div>
    </div>

    <div x-show="open" x-transition class="border-t bg-(--mdh-nav-bg) lg:hidden" style="display:none; border-color: var(--mdh-nav-border)">
        <div class="space-y-1 px-4 py-3">
            @foreach ($links as $link)
                <a href="{{ route($link['route']) }}" wire:navigate @class([
                    'block rounded-lg px-3 py-2 text-sm font-semibold uppercase tracking-wider',
                    'bg-(--mdh-nav-active-bg) text-(--mdh-nav-active-text)' => request()->routeIs($link['match']),
                    'text-(--mdh-nav-link) hover:bg-[#1a1a1a]' => ! request()->routeIs($link['match']),
                ])>{{ $link['label'] }}</a>
            @endforeach
        </div>
    </div>
</nav>
