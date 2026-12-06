{{--
    Hero radio widget — native recreation of the Luna Radio "big" player.
    Credentials extracted from the original WP embed:
      stream:   https://uk7.internet-radio.com/proxy/movedahouse (served via /api/now-playing live_url)
      metadata: https://www.internet-radio.com/ssl/uk7/8000/currentsong (via NowPlayingService)
      cover:    /img/MDH-LOgo-Light.jpg
      theme:    bg #0c0c0c, font #fff, highlight #ff0000,
                visualizer #990404 / #d04345 / #85a752 / #067dcc
    Controls the shared persistent player (partials/player) via mdh:* events.
--}}
<div
    x-data="mdhHeroPlayer"
    class="relative h-[300px] w-full overflow-hidden border-2"
    style="background: rgba(12,12,12,0.82); border-color: #800000;"
>
    {{-- Blurred cover backdrop --}}
    <div
        class="absolute inset-0"
        style="background-image: url('/img/MDH-LOgo-Light.jpg'); background-size: cover; background-position: center; filter: blur(18px); opacity: 0.5;"
    ></div>

    {{-- Real-time visualizer canvas --}}
    <div x-show="vizOn" class="absolute inset-0" style="z-index: 1;">
        <canvas id="mdh-hero-viz" class="block h-full w-full" style="opacity: 0.9;"></canvas>
    </div>

    {{-- Foreground UI --}}
    <div class="absolute inset-0 flex flex-col items-center px-4 pb-3 pt-2" style="z-index: 2;">
        {{-- Live indicator (top-right) --}}
        <div class="absolute right-3 top-2 flex items-center gap-1.5">
            <span
                x-show="playing"
                class="relative flex h-2 w-2"
            >
                <span class="absolute h-full w-full animate-ping rounded-full bg-[#ff0000] opacity-70"></span>
                <span class="relative h-2 w-2 rounded-full bg-[#ff0000]"></span>
            </span>
            <svg class="h-4 w-4" :style="playing ? 'fill:#ff0000' : 'fill:rgba(255,255,255,0.35)'" viewBox="0 0 24 24"><path d="M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8zm0-5a9 9 0 0 1 9 9c0 1.1-.1 2.2-.4 3.2l2 2A11 11 0 0 0 23 12a11 11 0 0 0-22 0c0 1.6.4 3.1 1 4.5l2-2A8.9 8.9 0 0 1 3 12a9 9 0 0 1 9-9zm0 13a9 9 0 0 1-9-9c0-1.1.1-2.2.4-3.2l-2-2A11 11 0 0 0 1 12a11 11 0 0 0 22 0c0-1.6-.4-3.1-1-4.5l-2 2A8.9 8.9 0 0 1 21 12a9 9 0 0 1-9 9z" transform="scale(0.9) translate(1.3,1.3)"/></svg>
        </div>

        {{-- Square cover art with light ring --}}
        <img
            src="/img/MDH-LOgo-Light.jpg"
            alt="MoveDaHouse"
            class="h-[92px] w-[92px] border-[5px] border-white/20 bg-white/10 object-cover sm:h-[110px] sm:w-[110px]"
            draggable="false"
        />

        {{-- Station label --}}
        <div class="mt-1.5 text-[10px] font-bold uppercase tracking-[0.35em] text-white/80 sm:text-[11px]">Now Playing</div>

        {{-- Scrolling track title --}}
        <div class="relative mt-0.5 h-7 w-full max-w-xl overflow-hidden">
            <div class="mdh-ticker-track flex w-max">
                <span class="whitespace-nowrap px-4 text-base font-bold text-white sm:text-xl" x-text="displayTitle()"></span>
                <span class="whitespace-nowrap px-4 text-base font-bold text-white sm:text-xl" x-text="displayTitle()" aria-hidden="true"></span>
            </div>
        </div>

        <div class="flex-1"></div>

        {{-- Offline notice --}}
        <div x-show="offline" x-cloak class="mb-2 text-xs font-semibold uppercase tracking-[0.25em] text-white/60">Radio is offline</div>

        {{-- Volume row --}}
        <div class="flex w-full max-w-lg items-center gap-3" x-show="!offline">
            <svg class="h-4 w-4 shrink-0 text-white/80" viewBox="0 0 24 24" fill="currentColor"><path d="M3 9v6h4l5 5V4L7 9H3zm13.5 3a4.5 4.5 0 0 0-2.5-4v8a4.5 4.5 0 0 0 2.5-4zM14 3.2v2.1a7 7 0 0 1 0 13.4v2.1a9 9 0 0 0 0-17.6z"/></svg>
            <input
                type="range" min="0" max="1" step="0.01"
                :value="volume"
                @input="setVolume($event)"
                class="h-1 flex-1 cursor-pointer accent-[#ff0000]"
                aria-label="Volume"
            />
            <span class="w-9 shrink-0 text-right text-[10px] font-semibold tabular-nums text-white/70" x-text="Math.round(volume * 100) + '%'"></span>
        </div>

        {{-- Play / pause --}}
        <div class="mt-2.5 flex items-center justify-center gap-8" x-show="!offline">
            <button
                type="button"
                @click="toggle()"
                class="flex h-14 w-14 items-center justify-center rounded-full border border-white/30 bg-white/10 text-white backdrop-blur-sm transition hover:bg-white/20"
                :aria-label="playing ? 'Pause' : 'Play'"
            >
                <svg x-show="!playing" class="ml-0.5 h-6 w-6" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                <svg x-show="playing" class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24"><path d="M6 5h4v14H6zM14 5h4v14h-4z"/></svg>
            </button>

            {{-- Visualizer toggle --}}
            <button
                type="button"
                @click="vizOn = !vizOn"
                class="flex h-8 w-8 items-center justify-center rounded border transition"
                :class="vizOn ? 'border-[#ff0000] bg-[#ff0000]/20 text-[#ff5a4d]' : 'border-white/25 bg-white/5 text-white/50 hover:text-white'"
                title="Toggle visualizer"
                aria-label="Toggle visualizer"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor"><path d="M4 20V10h3v10H4zm6.5 0V4h3v16h-3zM17 20v-7h3v7h-3z"/></svg>
            </button>
        </div>
    </div>
</div>
