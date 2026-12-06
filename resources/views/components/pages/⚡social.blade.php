<?php

use App\Models\Setting;
use App\Services\StreamManager;
use Livewire\Component;

new class extends Component
{
    public ?string $kickUrl = null;
    public string $contactEmail = '';

    public function mount(StreamManager $streams): void
    {
        $this->kickUrl = $streams->kickEnabled() ? $streams->kickChannelUrl() : null;
        $this->contactEmail = Setting::get('contact_email', '');
    }
};
?>

<div>
    @include('partials.page-header', [
        'title' => 'Social & Contact',
        'subtitle' => 'Connect with MoveDaHouse — live chat, video, and booking inquiries.',
        'crumb' => 'Home > Social & Contact',
    ])

    <div class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
    <div class="mt-2 grid gap-4 sm:grid-cols-2">
        <a href="{{ route('chat') }}" wire:navigate class="card group p-6 transition hover:border-[#B81D13]">
            <div class="font-display text-lg font-bold text-white group-hover:text-[#ff8a80]">Chat Room &amp; Streams</div>
            <p class="mt-1 text-sm text-zinc-500">Join the live chat, hang out, and send track requests to the DJ booth.</p>
        </a>

        @if ($kickUrl)
            <a href="{{ $kickUrl }}" target="_blank" rel="noopener" class="card group p-6 transition hover:border-[#B81D13]">
                <div class="font-display text-lg font-bold text-white group-hover:text-[#ff8a80]">MoveDaHouse TV</div>
                <p class="mt-1 text-sm text-zinc-500">Watch the booth cam and shows live on Kick.com.</p>
            </a>
        @endif

        <div class="card p-6">
            <div class="font-display text-lg font-bold text-white">Contact</div>
            @if ($contactEmail)
                <p class="mt-1 text-sm text-zinc-500">
                    Booking &amp; inquiries:
                    <a href="mailto:{{ $contactEmail }}" class="text-[#ff8a80] hover:underline">{{ $contactEmail }}</a>
                </p>
            @else
                <p class="mt-1 text-sm text-zinc-500">Reach us through the chat room — the team reads every message.</p>
            @endif
        </div>

        <a href="{{ route('djs') }}" wire:navigate class="card group p-6 transition hover:border-[#B81D13]">
            <div class="font-display text-lg font-bold text-white group-hover:text-[#ff8a80]">DJ’s &amp; Schedule</div>
            <p class="mt-1 text-sm text-zinc-500">Meet the residents and check who's on air this week.</p>
        </a>
    </div>
    </div>
</div>
