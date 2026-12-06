@php
    $design = app(\App\Services\DesignService::class);
    $footerOn = (bool) \App\Models\Setting::get('footer_enabled', true);
@endphp

@if ($footerOn)
<footer class="font-sans text-white">
    {{-- Upper widget band --}}
    <div class="bg-(--mdh-footer-bg-top) px-5 py-10">
        <div class="mx-auto grid max-w-[1100px] gap-7 sm:grid-cols-2 lg:grid-cols-4">

            @if ($design->logoFooter())
                <div class="sm:col-span-2 lg:col-span-4">
                    <img src="{{ $design->logoFooter() }}" alt="{{ config('app.name') }}" class="mx-auto h-14 w-auto" />
                </div>
            @endif

            {{-- Column 1: Player Listen Links --}}
            @if (\App\Models\Setting::get('footer_listen', true))
            <div>
                <h3 class="mb-4 text-[16px] font-medium text-white">Player Listen Links</h3>
                <ul class="space-y-3">
                    @foreach ($design->listenLinks() as $link)
                        <li><a href="{{ $link['url'] }}" target="_blank" rel="noopener" class="text-[13px] text-[#f2f2f2] hover:underline">{{ $link['label'] }}</a></li>
                    @endforeach
                </ul>
            </div>
            @endif

            {{-- Column 2: Worldwide Listener Map --}}
            @if (\App\Models\Setting::get('footer_map', true))
            <div>
                <h3 class="mb-4 text-[16px] font-medium text-white">Worldwide Listener Map</h3>
                <div class="relative h-[190px] w-full overflow-hidden border border-white/10 bg-[#1d2c4d]">
                    {!! $design->mapHtml() !!}
                </div>
                <p class="mt-1.5 text-center text-[11px]">
                    <a href="https://db-ip.com/" target="_blank" rel="noopener" class="text-white/75 hover:underline">IP Geolocation by DB-IP</a>
                </p>
            </div>
            @endif

            {{-- Column 3: Like, Follow, Share, Post --}}
            @if (\App\Models\Setting::get('footer_social', true))
            <div>
                <h3 class="mb-4 text-[16px] font-medium text-white">Like, Follow, Share, Post</h3>
                <div class="flex flex-col items-start gap-2">
                    @foreach ($design->socialItems() as $item)
                        <a href="{{ $item['url'] }}" target="_blank" rel="noopener"
                           class="inline-flex min-w-[110px] items-center justify-center gap-1.5 rounded-md px-2.5 py-1.5 text-xs font-bold text-white hover:opacity-85"
                           style="background-color: {{ $item['bg'] ?? '#1a1a1a' }}">
                            {{ $item['label'] }}
                            @if (! empty($item['sub']))
                                <span class="font-normal opacity-80">{{ $item['sub'] }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- Column 4: Make A Donation --}}
            @if (\App\Models\Setting::get('footer_donation', true))
                @php $donate = $design->donate(); @endphp
            <div>
                <h3 class="mb-4 text-[16px] font-medium text-white">Make A Donation</h3>
                <a href="{{ $donate['url'] }}" target="_blank" rel="noopener"
                   class="mb-2.5 inline-block rounded-md border-2 border-[#d4d4d4] px-6 py-1.5 text-lg font-extrabold tracking-wider text-white hover:brightness-110"
                   style="background: linear-gradient(to bottom, {{ $donate['from'] }}, {{ $donate['to'] }})">
                    {{ $donate['label'] }}
                </a>
                <div class="flex items-center gap-1.5 text-[10px] font-semibold text-white/90">
                    <span class="rounded-sm bg-[#1a1a1a] px-1.5 py-0.5">Mastercard</span>
                    <span class="rounded-sm bg-[#1a1a1a] px-1.5 py-0.5">VISA</span>
                    <span class="rounded-sm bg-[#1a1a1a] px-1.5 py-0.5">Maestro</span>
                    <span class="rounded-sm bg-[#1a1a1a] px-1.5 py-0.5">Direct Debit</span>
                </div>
            </div>
            @endif
        </div>
    </div>

    {{-- Bottom copyright strip --}}
    <div class="relative bg-(--mdh-footer-bg-bottom) px-10 py-[18px] text-center text-xs text-white/85">
        <p>{{ $design->footerCopyright() }} – © {{ date('Y') }}</p>
        <button
            type="button"
            onclick="window.scrollTo({ top: 0, behavior: 'smooth' })"
            aria-label="Back to top"
            class="absolute right-5 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-[3px] bg-[#1A1A1A] font-bold text-white shadow hover:bg-[#2a2a2a]"
        >
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7"/></svg>
        </button>
    </div>
</footer>
@endif
