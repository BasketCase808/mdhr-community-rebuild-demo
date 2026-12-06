<div
    x-data="mdhPlayer"
    x-init="init()"
    x-cloak
    class="fixed inset-x-0 bottom-0 z-50"
>
    {{-- Full-screen visualizer mode --}}
    <div
        x-show="fullscreen"
        x-transition.opacity
        class="fixed inset-0 z-[60] flex flex-col bg-ink-950/95 backdrop-blur-md"
        style="display: none;"
    >
        <div class="flex items-center justify-between px-6 py-4">
            <div class="font-display text-sm font-bold tracking-[0.3em] text-neon-400">MOVE DA HOUSE</div>
            <button @click="fullscreen = false" class="btn-ghost !px-3 !py-1.5 text-xs">Exit Fullscreen</button>
        </div>

        <div class="relative flex-1 px-6 pb-8">
            <canvas id="mdh-canvas-full" class="eq-canvas absolute inset-0 h-full w-full"></canvas>

            <div class="pointer-events-none absolute inset-x-0 bottom-10 flex flex-col items-center gap-3 text-center">
                <div class="font-display text-[10px] font-bold uppercase tracking-[0.4em] text-zinc-600">{{ \App\Models\Setting::get('visualizer_watermark', 'Move Da House') }}</div>
                <template x-if="source?.artwork || meta.artwork">
                    <img
                        :src="source?.artwork || meta.artwork"
                        class="h-28 w-28 rounded-2xl border border-ink-600 object-cover shadow-[0_0_60px_rgba(184,29,19,0.3)]"
                        alt=""
                    />
                </template>
                <div class="font-display text-2xl font-bold text-white md:text-4xl" x-text="source?.title || meta.title || 'Move Da House'"></div>
                <div class="text-sm uppercase tracking-[0.25em] text-neon-300" x-text="source?.artist || meta.artist || 'Live'"></div>
                <div class="mt-2 flex items-center gap-3" x-show="source?.type === 'recording'">
                    <span class="text-xs text-zinc-400" x-text="fmtTime(currentTime)"></span>
                    <input type="range" min="0" max="1" step="0.001" :value="duration ? currentTime / duration : 0"
                           @input="seek(parseFloat($event.target.value))"
                           class="w-64 accent-neon-500" />
                    <span class="text-xs text-zinc-400" x-text="fmtTime(duration)"></span>
                </div>
            </div>

            {{-- floating transport controls --}}
            <div class="absolute bottom-4 left-1/2 flex -translate-x-1/2 items-center gap-2 rounded-full border border-ink-600 bg-ink-900/80 px-4 py-2 backdrop-blur">
                <button @click="toggle()" class="flex h-10 w-10 items-center justify-center rounded-full bg-neon-600 text-white hover:bg-neon-500">
                    <svg x-show="!isPlaying" class="ml-0.5 h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                    <svg x-show="isPlaying" class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M6 5h4v14H6zM14 5h4v14h-4z"/></svg>
                </button>
                <select x-model="visual" class="rounded-md border border-ink-600 bg-ink-850 px-2 py-1 text-xs text-zinc-300">
                    <option value="spectrum">Spectrum</option>
                    <option value="waveform">Waveform</option>
                    <option value="pulse">Pulse</option>
                    <option value="bars">Bars</option>
                </select>
                <input type="range" min="0" max="1" step="0.01" x-model.number="volume" class="w-20 accent-neon-500" />
            </div>
        </div>
    </div>

    {{-- Bottom player bar --}}
    <div class="border-t-2 border-[#4A0803] bg-[#0d0d0d]/95 backdrop-blur-md">
        {{-- Visualizer strip — hidden until enabled via the EQ toggle --}}
        <div x-show="vizEnabled" x-transition.opacity class="border-b border-ink-700/60" style="display:none">
            <canvas id="mdh-canvas" class="eq-canvas block h-12 w-full"></canvas>
        </div>

        <div class="mx-auto flex h-[4.5rem] max-w-[1600px] items-center gap-4 px-4 sm:px-6">
            {{-- Left: transport + now playing --}}
            <div class="flex min-w-0 items-center gap-3">
                <button
                    @click="toggle()"
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-neon-600 text-white shadow-[0_0_18px_rgba(184,29,19,0.45)] transition hover:bg-neon-500"
                    :title="isPlaying ? 'Pause' : 'Tune In'"
                >
                    <svg x-show="!isPlaying" class="ml-0.5 h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                    <svg x-show="isPlaying" class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M6 5h4v14H6zM14 5h4v14h-4z"/></svg>
                </button>

                <div class="relative hidden h-10 w-10 shrink-0 sm:block">
                    <template x-if="source?.artwork || meta.artwork">
                        <img :src="source?.artwork || meta.artwork" class="h-10 w-10 rounded-md border border-ink-600 object-cover" alt="" />
                    </template>
                    <template x-if="!(source?.artwork || meta.artwork)">
                        <img src="/img/mdh-172x172.jpg" class="h-10 w-10 rounded-md border border-ink-600 object-cover" alt="Move Da House" />
                    </template>
                    <span x-show="isPlaying" class="absolute -right-1 -top-1 flex h-2.5 w-2.5">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-neon-400 opacity-60"></span>
                        <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-neon-400"></span>
                    </span>
                </div>

                <div class="min-w-0 max-w-[14rem] sm:max-w-[18rem]">
                    <div class="truncate text-sm font-semibold text-white" x-text="source?.title || meta.title || 'Move Da House'"></div>
                    <div class="truncate text-xs text-neon-300/90" x-text="source?.artist || meta.artist || 'Live'"></div>
                </div>
            </div>

            {{-- Center: recording scrubber or schedule context --}}
            <div class="hidden min-w-0 flex-1 items-center justify-center gap-3 px-4 md:flex"
                 x-show="source?.type === 'recording' || schedule?.now || schedule?.next">
                <template x-if="source?.type === 'recording'">
                    <div class="flex w-full max-w-md items-center gap-2">
                        <span class="shrink-0 text-[11px] tabular-nums text-zinc-500" x-text="fmtTime(currentTime)"></span>
                        <input type="range" min="0" max="1" step="0.001"
                               :value="duration ? currentTime / duration : 0"
                               @input="seek(parseFloat($event.target.value))"
                               class="h-1 w-full cursor-pointer accent-neon-500" />
                        <span class="shrink-0 text-[11px] tabular-nums text-zinc-500" x-text="fmtTime(duration)"></span>
                    </div>
                </template>
                <div class="flex items-center gap-4 text-[11px] text-zinc-500" x-show="source?.type !== 'recording' && (schedule?.now || schedule?.next)">
                    <span class="max-w-[120px] truncate" x-show="schedule?.previous" :title="schedule?.previous?.title">
                        <span class="text-zinc-600">PREV</span> <span x-text="schedule?.previous?.title"></span>
                    </span>
                    <span class="max-w-[140px] truncate text-neon-300" x-show="schedule?.now" :title="schedule?.now?.title">
                        <span class="relative mr-1 inline-flex h-1.5 w-1.5"><span class="absolute h-full w-full animate-ping rounded-full bg-neon-400 opacity-70"></span><span class="relative h-1.5 w-1.5 rounded-full bg-neon-400"></span></span>
                        ON AIR <span x-text="schedule?.now?.title"></span>
                    </span>
                    <span class="max-w-[120px] truncate" x-show="schedule?.next" :title="schedule?.next?.title">
                        <span class="text-zinc-600">NEXT</span> <span x-text="schedule?.next?.title"></span>
                    </span>
                </div>
            </div>

            {{-- Right: utilities --}}
            <div class="ml-auto flex shrink-0 items-center gap-1">
                <button @click="expanded = !expanded" class="btn-ghost !px-2.5 !py-1.5" :class="expanded && '!border-neon-600/60 !text-neon-300'" title="Schedule">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </button>

                <div class="hidden items-center gap-2 px-1 md:flex">
                    <svg class="h-4 w-4 shrink-0 text-zinc-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z"/></svg>
                    <input type="range" min="0" max="1" step="0.01" x-model.number="volume" class="w-20 cursor-pointer accent-neon-500" title="Volume" />
                </div>

                <button @click="vizEnabled = !vizEnabled" class="btn-ghost !px-2.5 !py-1.5" :class="vizEnabled && '!border-neon-600/60 !text-neon-300'" title="Toggle visualizer">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zM9 10l12-3"/></svg>
                </button>

                <template x-if="vizEnabled">
                    <div class="hidden items-center gap-1.5 sm:flex">
                        <select x-model="visual" class="rounded-md border border-ink-700 bg-ink-850 px-1.5 py-1 text-[11px] text-zinc-400" title="Visualizer style">
                            <option value="spectrum">Spectrum</option>
                            <option value="waveform">Waveform</option>
                            <option value="pulse">Pulse</option>
                            <option value="bars">Bars</option>
                        </select>
                        <button @click="fullscreen = !fullscreen" class="btn-ghost !px-2.5 !py-1.5" title="Fullscreen visualizer">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/></svg>
                        </button>
                    </div>
                </template>
            </div>
        </div>

        {{-- Expanded schedule drawer --}}
        <div x-show="expanded" x-transition class="border-t border-ink-700 bg-ink-900/95">
            <div class="mx-auto grid max-w-[1600px] gap-4 px-5 py-4 sm:grid-cols-3">
                <template x-for="slot in ['previous','now','next']" :key="slot">
                    <div class="rounded-xl border border-ink-700 bg-ink-850 p-3">
                        <div class="text-[10px] font-bold uppercase tracking-[0.2em] text-zinc-500" x-text="slot === 'now' ? 'On Air Now' : (slot === 'previous' ? 'Previous Show' : 'Up Next')"></div>
                        <template x-if="schedule?.[slot]">
                            <div>
                                <div class="mt-1 truncate text-sm font-semibold text-white" x-text="schedule?.[slot]?.title"></div>
                                <div class="truncate text-xs text-neon-300" x-text="schedule?.[slot]?.dj || (schedule?.[slot]?.is_autodj ? 'AutoDJ' : '')"></div>
                                <div class="mt-1 text-[11px] text-zinc-500">
                                    <span x-show="schedule?.[slot]?.progress !== null && schedule?.[slot]?.progress !== undefined">
                                        <span class="text-neon-400" x-text="Math.round(schedule?.[slot]?.progress * 100) + '%'"></span> through
                                    </span>
                                    <span x-show="schedule?.[slot]?.seconds_until" x-text="fmtCountdown(schedule?.[slot]?.seconds_until)"></span>
                                </div>
                            </div>
                        </template>
                        <template x-if="!schedule?.[slot]">
                            <div class="mt-1 text-xs text-zinc-600">—</div>
                        </template>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- Hidden audio element --}}
    <audio id="mdh-audio" preload="none" crossorigin="anonymous"></audio>
</div>
