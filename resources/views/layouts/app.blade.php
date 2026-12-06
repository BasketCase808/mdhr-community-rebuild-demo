<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', config('app.name', 'Move Da House'))</title>

        <link rel="icon" href="{{ \App\Models\Setting::get('logo_favicon', '/img/mdhlogo.gif') }}">
        <style>{!! app(\App\Services\DesignService::class)->cssVariables() !!}</style>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&family=unbounded:wght@500;700;900&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <script>
            window.MDH_BOOT = @json(app(\App\Services\NowPlayingService::class)->payload());
        </script>
    </head>
    <body class="font-sans antialiased pb-28 lg:pb-24" x-data="{ chatOpen: false }">
        <div class="min-h-screen">
            <livewire:layout.navigation />

            {{-- On-air ticker strip --}}
            @if (\App\Models\Setting::get('ticker_enabled', true))
            <div x-data="mdhTicker" class="overflow-hidden border-b bg-(--mdh-ticker-bg)" style="border-color: var(--mdh-ticker-border)">
                <div class="mdh-ticker-track flex w-max">
                    @for ($i = 0; $i < 2; $i++)
                        <div class="flex items-center gap-10 px-5 py-1.5 text-[11px] font-semibold uppercase tracking-[0.2em] text-zinc-400" @if ($i === 1) aria-hidden="true" @endif>
                            @if (\App\Models\Setting::get('ticker_onair', true))
                            <span class="flex items-center gap-2">
                                <span class="relative flex h-1.5 w-1.5">
                                    <span class="absolute h-full w-full animate-ping rounded-full bg-[#ff4a3d] opacity-70"></span>
                                    <span class="relative h-1.5 w-1.5 rounded-full bg-[#ff4a3d]"></span>
                                </span>
                                On Air — <span class="text-white" x-text="showLabel(now)"></span>
                                <span class="text-zinc-600" x-show="djLabel(next) || djLabel(now)">·</span>
                                <span class="text-[#ff8a80]" x-text="djLabel(now)"></span>
                            </span>
                            @endif
                            @if (\App\Models\Setting::get('ticker_upnext', true))
                            <span class="text-zinc-600">|</span>
                            <span>Up Next — <span class="text-white" x-text="showLabel(next)"></span> <span class="text-[#ff8a80]" x-text="djLabel(next)"></span></span>
                            @endif
                            @if (\App\Models\Setting::get('ticker_time', true))
                            <span class="text-zinc-600">|</span>
                            <span>Station Time — <span class="tabular-nums text-white" x-text="time"></span></span>
                            @endif
                            @if (\App\Models\Setting::get('ticker_tagline', true))
                            <span class="text-zinc-600">|</span>
                            <span class="text-[#ff8a80]">Move Da House — Underground House Music Radio &amp; TV</span>
                            @endif
                            @php $tickerCustom = app(\App\Services\DesignService::class)->tickerCustom(); @endphp
                            @if ($tickerCustom)
                            <span class="text-zinc-600">|</span>
                            @if (filter_var($tickerCustom, FILTER_VALIDATE_URL))
                            <a href="{{ $tickerCustom }}" target="_blank" rel="noopener" class="text-[#ff8a80] hover:underline">{{ $tickerCustom }}</a>
                            @else
                            <span class="text-[#ff8a80]">{{ $tickerCustom }}</span>
                            @endif
                            @endif
                            <span class="text-zinc-600">|</span>
                        </div>
                    @endfor
                </div>
            </div>
            @endif

            @if (request()->routeIs('admin.*'))
                @include('partials.admin-nav')
            @endif

            <main>
                {{ $slot }}
            </main>

            @include('partials.footer')
        </div>

        {{-- Persistent bottom media player — survives wire:navigate --}}
        @persist('mdh-player')
            @include('partials.player')
        @endpersist

        {{-- Persistent global chat drawer — survives wire:navigate --}}
        @persist('mdh-chat-drawer')
            <livewire:chat.drawer />
        @endpersist
    </body>
</html>
