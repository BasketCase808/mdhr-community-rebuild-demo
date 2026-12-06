@php
    $adminLinks = [
        ['route' => 'admin.dashboard', 'label' => 'Dashboard', 'match' => 'admin.dashboard'],
        ['route' => 'admin.stream', 'label' => 'Stream Hub', 'match' => 'admin.stream'],
        ['route' => 'admin.schedules', 'label' => 'Schedules', 'match' => 'admin.schedules'],
        ['route' => 'admin.djs', 'label' => 'DJs', 'match' => 'admin.djs'],
        ['route' => 'admin.users', 'label' => 'Users', 'match' => 'admin.users'],
        ['route' => 'admin.recorded-shows', 'label' => 'Recorded Shows', 'match' => 'admin.recorded-shows'],
        ['route' => 'admin.chat', 'label' => 'Chat', 'match' => 'admin.chat'],
        ['route' => 'admin.settings', 'label' => 'Settings', 'match' => 'admin.settings'],
        ['route' => 'admin.design', 'label' => 'Design', 'match' => 'admin.design'],
    ];
@endphp

<nav class="border-b border-[#4A0803] bg-[#170403]">
    <div class="mx-auto flex max-w-7xl items-center gap-1 overflow-x-auto px-4 py-2 sm:px-6 lg:px-8">
        <span class="mr-3 shrink-0 text-[10px] font-black uppercase tracking-[0.3em] text-[#ff5a4d]">Admin</span>
        @foreach ($adminLinks as $link)
            <a href="{{ route($link['route']) }}" wire:navigate @class([
                'shrink-0 rounded-md px-3 py-1.5 text-[11px] font-bold uppercase tracking-[0.12em] transition',
                'bg-[#3d0804] text-white shadow-[inset_0_-2px_0_#B81D13]' => request()->routeIs($link['match']),
                'text-zinc-400 hover:bg-[#24100c] hover:text-white' => ! request()->routeIs($link['match']),
            ])>{{ $link['label'] }}</a>
        @endforeach
    </div>
</nav>
