<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', config('app.name', 'Move Da House'))</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&family=unbounded:wght@500;700;900&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <script>
            window.MDH_BOOT = @json(app(\App\Services\NowPlayingService::class)->payload());
        </script>
    </head>
    <body class="font-sans antialiased pb-28 lg:pb-24" x-data="{ chatOpen: false }">
        <div class="min-h-screen">
            @unless (request()->routeIs('home'))
                <livewire:layout.navigation />
            @endunless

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
