import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

const reverbKey = import.meta.env.VITE_REVERB_APP_KEY;
const reverbHost = import.meta.env.VITE_REVERB_HOST ?? window.location.hostname;
const reverbPort = import.meta.env.VITE_REVERB_PORT ?? 8080;
const reverbScheme = import.meta.env.VITE_REVERB_SCHEME ?? 'http';

window.Echo = new Echo({
    broadcaster: 'reverb',
    key: reverbKey,
    wsHost: reverbHost,
    wsPort: reverbPort,
    wssPort: reverbPort,
    forceTLS: reverbScheme === 'https',
    enabledTransports: ['ws', 'wss'],
});

// MDH persistent media player: Alpine store + Web Audio visualizer.
// The player DOM lives in a @persist block so this state survives wire:navigate.

const VISUALS = ['spectrum', 'waveform', 'pulse', 'bars'];
const BAR_COUNT = 48;

function createPlayer() {
    return {
        // playback state
        source: null, // {type:'live'|'recording', url, title, artist, artwork, duration}
        audioUrl: null,
        isPlaying: false,
        volume: 0.85,
        currentTime: 0,
        duration: 0,
        visual: localStorage.getItem('mdh_visual') || 'spectrum',
        vizEnabled: localStorage.getItem('mdh_viz') === '1',
        fullscreen: false,
        expanded: false,
        showSchedule: true,
        schedule: { previous: null, now: null, next: null, serverTime: null },
        meta: { title: 'Move Da House', artist: 'Live', artwork: null },

        // web audio
        ctx: null,
        analyser: null,
        sourceNode: null,
        gainNode: null,
        freqData: null,
        timeData: null,
        rafId: null,
        canvas: null,
        beatPulse: 0,

        init() {
            window.mdhPlayerInstance = this;
            if (window.MDH_BOOT) {
                this.meta = window.MDH_BOOT.meta ?? this.meta;
                this.schedule = window.MDH_BOOT.schedule ?? this.schedule;
                this.audioUrl = window.MDH_BOOT.live_url ?? this.audioUrl;
            }
            this.$watch('visual', (v) => localStorage.setItem('mdh_visual', v));
            this.$watch('vizEnabled', (v) => {
                localStorage.setItem('mdh_viz', v ? '1' : '0');
                if (v) this.$nextTick(() => this.resizeCanvas());
            });
            this.$watch('volume', (v) => {
                if (this.gainNode) this.gainNode.gain.value = v;
                const el = document.getElementById('mdh-audio');
                if (el) el.volume = v;
            });
            this.bindAudio();
            this.bindEvents();
            this.fetchNowPlaying();
            setInterval(() => this.fetchNowPlaying(), 30000);
            this.$nextTick(() => this.mountCanvas());
        },

        bindAudio() {
            const el = document.getElementById('mdh-audio');
            if (!el) return;
            el.volume = this.volume;
            el.addEventListener('timeupdate', () => {
                this.currentTime = el.currentTime;
                if (this.source?.type === 'recording' && el.duration) {
                    this.duration = el.duration;
                }
            });
            el.addEventListener('loadedmetadata', () => {
                if (el.duration && isFinite(el.duration)) this.duration = el.duration;
            });
            el.addEventListener('play', () => { this.isPlaying = true; this.ensureAudioCtx(); this.startRender(); this.emitState(); });
            el.addEventListener('pause', () => { this.isPlaying = false; this.stopRender(); this.emitState(); });
            el.addEventListener('ended', () => { this.isPlaying = false; this.stopRender(); this.emitState(); });
            el.addEventListener('error', () => { this.isPlaying = false; });
        },

        bindEvents() {
            window.addEventListener('mdh:play', (e) => this.play(e.detail));
            window.addEventListener('mdh:toggle', () => this.toggle());
            window.addEventListener('mdh:volume', (e) => { this.volume = e.detail; });
            window.addEventListener('mdh:visual', (e) => { this.visual = e.detail; });
            window.addEventListener('mdh:fullscreen', () => { this.fullscreen = !this.fullscreen; });
            // Echo events for now-playing metadata
            window.Echo?.channel('station')
                .listen('.now-playing.updated', (e) => { this.meta = e; this.schedule = e.schedule ?? this.schedule; })
                .listen('.track-request', (e) => { window.dispatchEvent(new CustomEvent('mdh:track-request', { detail: e })); });
        },

        async fetchNowPlaying() {
            try {
                const res = await fetch('/api/now-playing', { headers: { Accept: 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                this.meta = data.meta ?? this.meta;
                this.schedule = data.schedule ?? this.schedule;
                if (!this.source && data.live_url) {
                    this.audioUrl = data.live_url;
                }
            } catch (_) { /* offline */ }
        },

        play(payload) {
            // payload: {type:'live'|'recording'|'url', url, title, artist, artwork, duration}
            if (!payload?.url) return;
            const same = this.audioUrl === payload.url;
            this.source = { type: payload.type ?? 'url', url: payload.url, title: payload.title, artist: payload.artist, artwork: payload.artwork, duration: payload.duration };
            this.audioUrl = payload.url;
            this.duration = payload.duration ?? 0;
            this.currentTime = 0;
            const el = document.getElementById('mdh-audio');
            if (!el) return;
            el.src = payload.url;
            el.load();
            if (same && this.isPlaying) return;
            el.play().catch(() => { this.isPlaying = false; });
        },

        emitState() {
            window.dispatchEvent(new CustomEvent('mdh:state', {
                detail: { isPlaying: this.isPlaying, volume: this.volume },
            }));
        },

        toggle() {
            const el = document.getElementById('mdh-audio');
            if (!el || !this.audioUrl) return;
            if (el.paused) el.play().catch(() => {});
            else el.pause();
        },

        seek(frac) {
            const el = document.getElementById('mdh-audio');
            if (el && isFinite(el.duration)) el.currentTime = frac * el.duration;
        },

        ensureAudioCtx() {
            if (this.ctx) return;
            const el = document.getElementById('mdh-audio');
            if (!el) return;
            try {
                this.ctx = new (window.AudioContext || window.webkitAudioContext)();
                this.sourceNode = this.ctx.createMediaElementSource(el);
                this.gainNode = this.ctx.createGain();
                this.gainNode.gain.value = this.volume;
                this.analyser = this.ctx.createAnalyser();
                this.analyser.fftSize = 2048;
                this.analyser.smoothingTimeConstant = 0.82;
                this.sourceNode.connect(this.gainNode);
                this.gainNode.connect(this.analyser);
                this.analyser.connect(this.ctx.destination);
                this.freqData = new Uint8Array(this.analyser.frequencyBinCount);
                this.timeData = new Uint8Array(this.analyser.fftSize);
            } catch (e) {
                console.warn('Web Audio unavailable (likely CORS):', e);
            }
        },

        mountCanvas() {
            this.canvasCompact = document.getElementById('mdh-canvas');
            this.canvasFull = document.getElementById('mdh-canvas-full');
            this.resizeCanvas();
            window.addEventListener('resize', () => this.resizeCanvas());
            // Keep the fullscreen canvas sized while open
            this.$watch('fullscreen', () => this.$nextTick(() => this.resizeCanvas()));
        },

        activeCanvas() {
            return this.fullscreen ? this.canvasFull : this.canvasCompact;
        },

        resizeCanvas() {
            [this.canvasCompact, this.canvasFull].forEach((c) => {
                if (!c) return;
                const r = c.getBoundingClientRect();
                const dpr = window.devicePixelRatio || 1;
                c.width = Math.max(1, r.width * dpr);
                c.height = Math.max(1, r.height * dpr);
            });
        },

        startRender() {
            if (this.rafId) return;
            const loop = () => {
                this.draw();
                this.rafId = requestAnimationFrame(loop);
            };
            this.rafId = requestAnimationFrame(loop);
        },

        stopRender() {
            if (this.rafId) cancelAnimationFrame(this.rafId);
            this.rafId = null;
            this.beatPulse = 0;
            [this.canvasCompact, this.canvasFull].forEach((c) => {
                const ctx = c?.getContext('2d');
                if (ctx) ctx.clearRect(0, 0, c.width, c.height);
            });
        },

        draw() {
            const canvas = this.activeCanvas();
            if (!canvas || canvas.width === 0) return;
            const ctx = canvas.getContext('2d');
            const w = canvas.width, h = canvas.height;
            ctx.clearRect(0, 0, w, h);
            if (!this.analyser || !this.isPlaying) {
                this.drawIdle(ctx, w, h);
                return;
            }
            this.analyser.getByteFrequencyData(this.freqData);
            this.analyser.getByteTimeDomainData(this.timeData);

            // beat detection: low-band energy
            const low = (this.freqData[1] + this.freqData[2] + this.freqData[3] + this.freqData[4]) / 4;
            if (low > 140) this.beatPulse = Math.min(1, this.beatPulse + 0.25);
            this.beatPulse *= 0.94;

            switch (this.visual) {
                case 'waveform': this.drawWave(ctx, w, h); break;
                case 'pulse': this.drawPulse(ctx, w, h); break;
                case 'bars': this.drawBars(ctx, w, h); break;
                default: this.drawSpectrum(ctx, w, h);
            }
        },

        drawIdle(ctx, w, h) {
            ctx.strokeStyle = 'rgba(255, 90, 77, 0.18)';
            ctx.lineWidth = 2;
            ctx.beginPath();
            for (let x = 0; x <= w; x += 8) {
                const y = h / 2 + Math.sin(x / 40) * h * 0.08;
                x === 0 ? ctx.moveTo(x, y) : ctx.lineTo(x, y);
            }
            ctx.stroke();
        },

        drawSpectrum(ctx, w, h) {
            const bins = Math.min(BAR_COUNT, this.freqData.length);
            const step = Math.floor(this.freqData.length / bins);
            const bw = w / bins;
            for (let i = 0; i < bins; i++) {
                // log-ish frequency mapping
                const idx = Math.floor(Math.pow(i / bins, 1.6) * (this.freqData.length - 1));
                const v = this.freqData[idx] / 255;
                const bh = Math.max(2, v * h * 0.92);
                const x = i * bw;
                const grad = ctx.createLinearGradient(0, h, 0, h - bh);
                grad.addColorStop(0, '#5A0A04');
                grad.addColorStop(0.6, '#B81D13');
                grad.addColorStop(1, '#FF8A5C');
                ctx.fillStyle = grad;
                const bwid = Math.max(2, bw * 0.62);
                ctx.fillRect(x + (bw - bwid) / 2, h - bh, bwid, bh);
            }
        },

        drawWave(ctx, w, h) {
            ctx.lineWidth = Math.max(2, h / 120);
            ctx.strokeStyle = '#FF5A4D';
            ctx.shadowColor = '#FF5A4D';
            ctx.shadowBlur = 12;
            ctx.beginPath();
            const slice = Math.floor(this.timeData.length / w);
            for (let x = 0; x < w; x++) {
                const v = this.timeData[x * slice] / 128 - 1;
                const y = h / 2 + v * h * 0.45;
                x === 0 ? ctx.moveTo(x, y) : ctx.lineTo(x, y);
            }
            ctx.stroke();
            ctx.shadowBlur = 0;
        },

        drawPulse(ctx, w, h) {
            const cx = w / 2, cy = h / 2;
            const maxR = Math.min(w, h) * 0.46;
            // concentric reactive rings
            for (let ring = 0; ring < 4; ring++) {
                const base = 0.25 + ring * 0.2;
                const energy = this.freqEnergy(ring);
                const r = maxR * (base + energy * 0.25 + this.beatPulse * 0.06 * (ring + 1));
                ctx.beginPath();
                ctx.arc(cx, cy, r, 0, Math.PI * 2);
                ctx.strokeStyle = `rgba(${255 - ring * 45},${90 - ring * 30},${60 - ring * 20},${0.65 - ring * 0.13})`;
                ctx.lineWidth = Math.max(1.5, maxR * 0.02);
                ctx.stroke();
            }
            // radial bars
            const bars = 64;
            for (let i = 0; i < bars; i++) {
                const a = (i / bars) * Math.PI * 2;
                const idx = Math.floor(Math.pow(i / bars, 1.5) * (this.freqData.length - 1));
                const v = this.freqData[idx] / 255;
                const len = v * maxR * 0.5;
                ctx.strokeStyle = `rgba(255,138,92,${0.25 + v * 0.6})`;
                ctx.lineWidth = 3;
                ctx.beginPath();
                ctx.moveTo(cx + Math.cos(a) * maxR * 0.32, cy + Math.sin(a) * maxR * 0.32);
                ctx.lineTo(cx + Math.cos(a) * (maxR * 0.32 + len), cy + Math.sin(a) * (maxR * 0.32 + len));
                ctx.stroke();
            }
        },

        freqEnergy(band) {
            const bins = this.freqData.length;
            const from = Math.floor(bins * band * 0.22);
            const to = Math.floor(bins * (band + 1) * 0.22);
            let sum = 0;
            for (let i = from; i < to; i++) sum += this.freqData[i];
            return (sum / ((to - from) || 1)) / 255;
        },

        drawBars(ctx, w, h) {
            // minimal dark bar: thin mirrored bars
            const bars = 32;
            const bw = w / bars;
            for (let i = 0; i < bars; i++) {
                const idx = Math.floor(Math.pow(i / bars, 1.4) * (this.freqData.length - 1));
                const v = this.freqData[idx] / 255;
                const bh = Math.max(1, v * h);
                ctx.fillStyle = `rgba(255,90,77,${0.25 + v * 0.55})`;
                ctx.fillRect(i * bw + bw * 0.2, (h - bh) / 2, bw * 0.6, bh);
            }
        },

        fmtTime(sec) {
            if (!isFinite(sec) || sec == null) return '0:00';
            const m = Math.floor(sec / 60), s = Math.floor(sec % 60);
            return `${m}:${String(s).padStart(2, '0')}`;
        },

        fmtCountdown(sec) {
            if (sec == null) return '';
            if (sec < 3600) return `in ${Math.max(1, Math.round(sec / 60))}m`;
            const h = Math.floor(sec / 3600), m = Math.round((sec % 3600) / 60);
            return `in ${h}h ${m}m`;
        },
    };
}

function createTicker() {
    return {
        now: null,
        next: null,
        tz: 'UTC',
        time: '',

        async init() {
            await this.load();
            setInterval(() => this.load(), 30000);
            setInterval(() => this.tick(), 1000);
            this.tick();
        },

        async load() {
            try {
                const res = await fetch('/api/now-playing', { headers: { Accept: 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                this.now = data.schedule?.now ?? null;
                this.next = data.schedule?.next ?? null;
                this.tz = data.timezone || 'UTC';
            } catch (_) { /* offline */ }
        },

        tick() {
            this.time = new Date().toLocaleTimeString('en-GB', { timeZone: this.tz, hour12: false });
        },

        showLabel(s) {
            if (!s) return '—';
            return s.is_autodj ? (s.title || 'AutoDJ') : (s.title || '—');
        },

        djLabel(s) {
            if (!s) return '';
            return s.dj || (s.is_autodj ? 'AutoDJ' : '');
        },
    };
}

// Hero-section radio widget: recreates the Luna Radio "big" player UI.
// It does not own an <audio> element — it drives the shared persistent
// player via mdh:* events and reads metadata from /api/now-playing.
function createHeroPlayer() {
    return {
        playing: false,
        volume: 0.85,
        title: 'Move Da House',
        artist: 'Live',
        artwork: '/img/MDH-LOgo-Light.jpg',
        offline: false,
        vizOn: localStorage.getItem('mdh_hero_viz') !== '0',
        canvas: null,
        rafId: null,
        freqData: null,

        init() {
            this.$watch('vizOn', (v) => localStorage.setItem('mdh_hero_viz', v ? '1' : '0'));
            this.offline = !(window.MDH_BOOT?.live_url);
            this.title = window.MDH_BOOT?.meta?.title ?? this.title;
            this.artist = window.MDH_BOOT?.meta?.artist ?? this.artist;
            this.artwork = window.MDH_BOOT?.meta?.artwork || this.artwork;

            window.addEventListener('mdh:state', (e) => {
                this.playing = e.detail.isPlaying;
                this.volume = e.detail.volume;
            });
            this.fetchMeta();
            setInterval(() => this.fetchMeta(), 20000);
            this.$nextTick(() => {
                this.canvas = document.getElementById('mdh-hero-viz');
                this.resize();
                window.addEventListener('resize', () => this.resize());
                this.loop();
            });
        },

        async fetchMeta() {
            try {
                const res = await fetch('/api/now-playing', { headers: { Accept: 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                this.title = data.meta?.title ?? this.title;
                this.artist = data.meta?.artist ?? this.artist;
                this.artwork = data.meta?.artwork || this.artwork;
                this.offline = !(data.live_url);
            } catch (_) { /* offline */ }
        },

        displayTitle() {
            const artist = (this.artist || '').trim();
            const live = ['live', ''].includes(artist.toLowerCase());
            return live ? this.title : `${artist} - ${this.title}`;
        },

        toggle() {
            window.dispatchEvent(new CustomEvent('mdh:toggle'));
        },

        setVolume(e) {
            const v = parseFloat(e.target.value);
            this.volume = v;
            window.dispatchEvent(new CustomEvent('mdh:volume', { detail: v }));
        },

        resize() {
            if (!this.canvas) return;
            const dpr = window.devicePixelRatio || 1;
            const r = this.canvas.getBoundingClientRect();
            this.canvas.width = Math.max(1, r.width * dpr);
            this.canvas.height = Math.max(1, r.height * dpr);
        },

        loop() {
            this.draw();
            this.rafId = requestAnimationFrame(() => this.loop());
        },

        draw() {
            const canvas = this.canvas;
            if (!canvas || canvas.width === 0) return;
            const dpr = window.devicePixelRatio || 1;
            const ctx = canvas.getContext('2d');
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            const w = canvas.width / dpr, h = canvas.height / dpr;
            ctx.clearRect(0, 0, w, h);

            const player = window.mdhPlayerInstance;
            const analyser = player?.analyser;
            if (!this.vizOn || !this.playing || !analyser) {
                this.drawIdle(ctx, w, h);
                return;
            }
            if (!this.freqData) this.freqData = new Uint8Array(analyser.frequencyBinCount);
            analyser.getByteFrequencyData(this.freqData);
            this.drawSpectrum(ctx, w, h);
        },

        drawIdle(ctx, w, h) {
            ctx.strokeStyle = 'rgba(255,255,255,0.10)';
            ctx.lineWidth = 2;
            ctx.beginPath();
            for (let x = 0; x <= w; x += 8) {
                const y = h / 2 + Math.sin(x / 40) * h * 0.06;
                x === 0 ? ctx.moveTo(x, y) : ctx.lineTo(x, y);
            }
            ctx.stroke();
        },

        drawSpectrum(ctx, w, h) {
            // Luna-style multicolor spectrum: 4-stop gradient across the width.
            const colors = ['#990404', '#d04345', '#85a752', '#067dcc'];
            const grad = ctx.createLinearGradient(0, 0, w, 0);
            colors.forEach((c, i) => grad.addColorStop(i / (colors.length - 1), c));
            ctx.fillStyle = grad;
            ctx.globalAlpha = 0.9;

            const bars = Math.floor(w / 14);
            const bw = w / bars;
            for (let i = 0; i < bars; i++) {
                const idx = Math.floor(Math.pow(i / bars, 1.6) * (this.freqData.length - 1));
                const v = this.freqData[idx] / 255;
                const bh = Math.max(2, v * h * 0.85);
                const bwid = Math.max(2, bw * 0.6);
                ctx.fillRect(i * bw + (bw - bwid) / 2, h - bh, bwid, bh);
            }
            ctx.globalAlpha = 1;
        },
    };
}

// Web Push subscription helper — used by the schedules reminder UI.
// Registers /sw.js once, then exposes window.mdhPushEnsure() which prompts
// for permission, subscribes via PushManager and stores the subscription
// server-side. Resolves true when the browser is subscribed.
window.mdhPushEnsure = async function () {
    if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
        return false;
    }

    try {
        const registration = await navigator.serviceWorker.register('/sw.js');
        await navigator.serviceWorker.ready;

        if (Notification.permission === 'denied') return false;
        if (Notification.permission === 'default') {
            const perm = await Notification.requestPermission();
            if (perm !== 'granted') return false;
        }

        const keyRes = await fetch('/push/vapid-key', {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        });
        if (!keyRes.ok) return false;
        const { key } = await keyRes.json();
        if (!key) return false;

        const existing = await registration.pushManager.getSubscription();
        const sub = existing ?? await registration.pushManager.subscribe({
            userVisibleOnly: true,
            applicationServerKey: key,
        });

        const json = sub.toJSON();
        const res = await fetch('/push/subscribe', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content ?? '',
            },
            credentials: 'same-origin',
            body: JSON.stringify(json),
        });

        return res.ok;
    } catch (e) {
        console.warn('Push subscription failed:', e);
        return false;
    }
};

// Register the service worker for push notifications on every page.
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}

document.addEventListener('alpine:init', () => {
    Alpine.data('mdhPlayer', createPlayer);
    Alpine.data('mdhTicker', createTicker);
    Alpine.data('mdhHeroPlayer', createHeroPlayer);
});

// Fallback if Alpine init already ran
if (window.Alpine) {
    Alpine.data('mdhPlayer', createPlayer);
    Alpine.data('mdhTicker', createTicker);
    Alpine.data('mdhHeroPlayer', createHeroPlayer);
}
