<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public LoginForm $form;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->validate();

        $this->form->authenticate();

        Session::regenerate();

        $target = match (auth()->user()->role) {
            'djuser', 'dj' => route('dj.portal', absolute: false),
            'admin', 'moderator' => route('admin.dashboard', absolute: false),
            default => route('dashboard', absolute: false),
        };

        $this->redirectIntended(default: $target, navigate: true);
    }
}; ?>

<div>
    {{-- Demo credentials --}}
    <div class="mb-6 rounded-lg border border-ink-700 bg-ink-850/60 p-3">
        <div class="mb-2 text-[10px] font-bold uppercase tracking-[0.25em] text-zinc-500">Demo logins</div>
        <div class="flex flex-wrap gap-2">
            <button type="button" @click="$wire.set('form.email', 'admin@movedahouse.com'); $wire.set('form.password', 'password')" class="rounded border border-neon-500/40 bg-neon-500/10 px-2.5 py-1 text-[11px] font-semibold text-neon-300 transition hover:bg-neon-500/20">
                Admin
            </button>
            <button type="button" @click="$wire.set('form.email', 'djtest@movedahouse.com'); $wire.set('form.password', 'password')" class="rounded border border-neon-500/40 bg-neon-500/10 px-2.5 py-1 text-[11px] font-semibold text-neon-300 transition hover:bg-neon-500/20">
                DJ User
            </button>
            <button type="button" @click="$wire.set('form.email', 'user@movedahouse.com'); $wire.set('form.password', 'password')" class="rounded border border-neon-500/40 bg-neon-500/10 px-2.5 py-1 text-[11px] font-semibold text-neon-300 transition hover:bg-neon-500/20">
                User
            </button>
        </div>
        <p class="mt-2 text-[10px] text-zinc-600">Password for all demo accounts: <code class="text-zinc-400">password</code></p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form wire:submit="login">
        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input wire:model="form.email" id="email" class="block mt-1 w-full" type="email" name="email" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('form.email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input wire:model="form.password" id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('form.password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="block mt-4">
            <label for="remember" class="inline-flex items-center">
                <input wire:model="form.remember" id="remember" type="checkbox" class="rounded border-ink-600 text-indigo-600  focus:ring-indigo-500" name="remember">
                <span class="ms-2 text-sm text-zinc-400">{{ __('Remember me') }}</span>
            </label>
        </div>

        <div class="flex items-center justify-end mt-4">
            @if (Route::has('password.request'))
                <a class="underline text-sm text-zinc-400 hover:text-zinc-100 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('password.request') }}" wire:navigate>
                    {{ __('Forgot your password?') }}
                </a>
            @endif

            <x-primary-button class="ms-3">
                {{ __('Log in') }}
            </x-primary-button>
        </div>
    </form>
</div>
