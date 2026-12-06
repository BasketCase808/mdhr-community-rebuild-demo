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
    </head>
    <body class="font-sans antialiased">
        <div class="flex min-h-screen flex-col">
            <div class="flex flex-1 items-center justify-center px-4 py-10">
                <div class="w-full max-w-md">
                    <div class="mb-8 text-center">
                        <a href="{{ route('home') }}" wire:navigate class="font-display text-2xl font-bold tracking-tight text-neon-400">
                            MOVE DA HOUSE
                        </a>
                        <p class="mt-1 text-sm text-zinc-500">Underground house radio</p>
                    </div>
                    <div class="card p-6">
                        {{ $slot }}
                    </div>
                </div>
            </div>

            @include('partials.footer')
        </div>
    </body>
</html>
