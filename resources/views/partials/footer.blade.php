<footer class="font-sans text-white">
    {{-- Upper widget band --}}
    <div class="bg-[#82150D] px-5 py-10">
        <div class="mx-auto grid max-w-[1100px] gap-7 sm:grid-cols-2 lg:grid-cols-4">

            {{-- Column 1: Player Listen Links --}}
            <div>
                <h3 class="mb-4 text-[16px] font-medium text-white">Player Listen Links</h3>
                <ul class="space-y-3">
                    <li><a href="https://control.internet-radio.com:2199/tunein/movedahouse.pls" target="_blank" rel="noopener" class="text-[13px] text-[#f2f2f2] hover:underline">Apple / Winamp</a></li>
                    <li><a href="https://mytuner-radio.com/radio/movedahouse-458661/" target="_blank" rel="noopener" class="text-[13px] text-[#f2f2f2] hover:underline">MyTuner</a></li>
                    <li><a href="https://control.internet-radio.com:2199/tunein/movedahouse.qtl" target="_blank" rel="noopener" class="text-[13px] text-[#f2f2f2] hover:underline">Quicktime</a></li>
                    <li><a href="https://control.internet-radio.com:2199/tunein/movedahouse.ram" target="_blank" rel="noopener" class="text-[13px] text-[#f2f2f2] hover:underline">Real Player</a></li>
                    <li><a href="https://control.internet-radio.com:2199/tunein/movedahouse.pls" target="_blank" rel="noopener" class="text-[13px] text-[#f2f2f2] hover:underline">VLC Player</a></li>
                    <li><a href="https://control.internet-radio.com:2199/tunein/movedahouse.asx" target="_blank" rel="noopener" class="text-[13px] text-[#f2f2f2] hover:underline">Windows Media Player</a></li>
                </ul>
            </div>

            {{-- Column 2: Worldwide Listener Map --}}
            <div>
                <h3 class="mb-4 text-[16px] font-medium text-white">Worldwide Listener Map</h3>
                <div class="relative h-[190px] w-full overflow-hidden border border-white/10 bg-[#1d2c4d]">
                    <iframe
                        src="https://www.google.com/maps?q=53.4809,-2.2374&z=3&output=embed"
                        title="Worldwide Listener Map"
                        class="absolute inset-0 h-full w-full border-0"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                        allowfullscreen
                    ></iframe>
                    {{-- Decorative listener pin clusters (UK / Ireland / W. Europe) --}}
                    <span class="pointer-events-none absolute left-[46%] top-[38%] flex h-8 w-8 -translate-x-1/2 -translate-y-1/2 items-center justify-center">
                        <span class="absolute h-full w-full animate-ping rounded-full bg-[#E53935]/40"></span>
                        <span class="h-3 w-3 rounded-full border-2 border-white/70 bg-[#E53935]"></span>
                    </span>
                    <span class="pointer-events-none absolute left-[44%] top-[34%] flex h-6 w-6 -translate-x-1/2 -translate-y-1/2 items-center justify-center">
                        <span class="absolute h-full w-full animate-ping rounded-full bg-[#E53935]/30" style="animation-delay:.6s"></span>
                        <span class="h-2.5 w-2.5 rounded-full border border-white/70 bg-[#E53935]"></span>
                    </span>
                    <span class="pointer-events-none absolute left-[42%] top-[42%] flex h-6 w-6 -translate-x-1/2 -translate-y-1/2 items-center justify-center">
                        <span class="absolute h-full w-full animate-ping rounded-full bg-[#E53935]/30" style="animation-delay:1.1s"></span>
                        <span class="h-2.5 w-2.5 rounded-full border border-white/70 bg-[#E53935]"></span>
                    </span>
                    <span class="pointer-events-none absolute left-[52%] top-[36%] flex h-5 w-5 -translate-x-1/2 -translate-y-1/2 items-center justify-center">
                        <span class="h-2 w-2 rounded-full border border-white/70 bg-[#E53935]"></span>
                    </span>
                    <span class="pointer-events-none absolute left-[49%] top-[44%] flex h-5 w-5 -translate-x-1/2 -translate-y-1/2 items-center justify-center">
                        <span class="h-2 w-2 rounded-full border border-white/70 bg-[#E53935]"></span>
                    </span>
                </div>
                <p class="mt-1.5 text-center text-[11px]">
                    <a href="https://db-ip.com/" target="_blank" rel="noopener" class="text-white/75 hover:underline">IP Geolocation by DB-IP</a>
                </p>
            </div>

            {{-- Column 3: Like, Follow, Share, Post --}}
            <div>
                <h3 class="mb-4 text-[16px] font-medium text-white">Like, Follow, Share, Post</h3>
                <div class="flex flex-col items-start gap-2">
                    <a href="https://x.com/intent/tweet?original_referer=https%3A%2F%2Fwww.movedahouse.com%2F&ref_src=twsrc%5Etfw%7Ctwcamp%5Ebuttonembed%7Ctwterm%5Eshare%7Ctwgr%5E&text=MoveDaHouse%20%7C%20Underground%20House%20Music&url=https%3A%2F%2Fwww.movedahouse.com%2F" target="_blank" rel="noopener"
                       class="inline-flex min-w-[110px] items-center gap-1.5 rounded-xl bg-black px-2.5 py-1.5 text-xs font-bold text-white hover:opacity-85">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                        Post
                    </a>
                    <a href="https://www.facebook.com/sharer/sharer.php?kid_directed_site=0&u=https%3A%2F%2Fwww.movedahouse.com%2F&display=popup&ref=plugin&src=share_button" target="_blank" rel="noopener"
                       class="inline-flex min-w-[110px] items-center gap-1.5 rounded-[3px] bg-[#1877F2] px-2.5 py-1.5 text-xs font-bold text-white hover:opacity-85">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                        Share <span class="font-normal opacity-80">1.9K</span>
                    </a>
                    <a href="https://www.youtube.com/subscribe_embed?usegapi=1&channelid=UC4-5QXo-pV3bXrmKd-fdSBA&layout=default&count=default&origin=https%3A%2F%2Fwww.movedahouse.com" target="_blank" rel="noopener"
                       class="inline-flex min-w-[110px] items-center gap-1.5 rounded-[3px] bg-[#FF0000] px-2.5 py-1.5 text-xs font-bold text-white hover:opacity-85">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
                        YouTube <span class="font-normal opacity-80">6K</span>
                    </a>
                    <a href="https://www.mixcloud.com/movedahouse/" target="_blank" rel="noopener"
                       class="inline-flex min-w-[110px] items-center rounded-[3px] bg-[#5000FF] px-2.5 py-1.5 text-xs font-bold tracking-wide text-white hover:opacity-85">
                        M-XCLOUD
                    </a>
                    <a href="https://kick.com/movedahouse-tv" target="_blank" rel="noopener"
                       class="inline-flex min-w-[110px] items-center gap-1.5 rounded-[3px] bg-black px-2.5 py-1.5 text-xs font-bold text-white hover:opacity-85">
                        <span class="flex h-3.5 w-3.5 items-center justify-center rounded-full bg-[#53FC18]">
                            <svg class="h-2 w-2" viewBox="0 0 24 24" fill="none" stroke="#000" stroke-width="3"><path d="M5 3l14 9-14 9V3z"/></svg>
                        </span>
                        KICK
                    </a>
                    <a href="https://www.twitch.tv/movedahouse" target="_blank" rel="noopener"
                       class="inline-flex min-w-[110px] items-center rounded-[3px] bg-[#6441A5] px-2.5 py-1.5 text-xs font-bold lowercase tracking-wide text-white hover:opacity-85">
                        twitch
                    </a>
                </div>
            </div>

            {{-- Column 4: Make A Donation --}}
            <div>
                <h3 class="mb-4 text-[16px] font-medium text-white">Make A Donation</h3>
                <a href="https://paypal.me/movedahouse?country.x=GB&locale.x=en_GB" target="_blank" rel="noopener"
                   class="mb-2.5 inline-block rounded-md border-2 border-[#d4d4d4] bg-gradient-to-b from-[#e52d27] to-[#8e0e00] px-6 py-1.5 text-lg font-extrabold tracking-wider text-white hover:brightness-110">
                    DONATE
                </a>
                <div class="flex items-center gap-1.5 text-[10px] font-semibold text-white/90">
                    <span class="rounded-sm bg-[#1a1a1a] px-1.5 py-0.5">Mastercard</span>
                    <span class="rounded-sm bg-[#1a1a1a] px-1.5 py-0.5">VISA</span>
                    <span class="rounded-sm bg-[#1a1a1a] px-1.5 py-0.5">Maestro</span>
                    <span class="rounded-sm bg-[#1a1a1a] px-1.5 py-0.5">Direct Debit</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Bottom copyright strip --}}
    <div class="relative bg-[#460904] px-10 py-[18px] text-center text-xs text-white/85">
        <p>MoveDaHouse is a advert free non-profit organisation – Established 16th July 2011 London U.K – © {{ date('Y') }}</p>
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
