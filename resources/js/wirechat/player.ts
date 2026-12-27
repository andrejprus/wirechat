import { component, type Stop } from './alpine';
import { clock, pauseOthers } from './media';
import { keepPlace } from './resume';

const RATES = [1, 1.5, 2];
const BARS = 40;
/** Larger files keep the drawn pattern instead of being downloaded to be measured. */
const DECODE_LIMIT = 8 * 1024 * 1024;

const waves = new Map<string, Promise<number[] | null>>();
/** Every player shows the speed, so all of them follow a change. */
const speeds = new Set<(rate: number) => void>();

function storedRate() {
    try {
        const rate = Number(window.localStorage.getItem('wirechat.rate'));
        return RATES.includes(rate) ? rate : 1;
    } catch {
        return 1;
    }
}

const PLAYED = 'wirechat.played';

function listened(): string[] {
    try {
        const ids: unknown = JSON.parse(window.localStorage.getItem(PLAYED) ?? '[]');
        return Array.isArray(ids) ? ids.map(String) : [];
    } catch {
        return [];
    }
}

function remember(id: string) {
    try {
        window.localStorage.setItem(PLAYED, JSON.stringify([...listened().slice(-499), id]));
    } catch {
        // Private browsing: the dot returns after a reload.
    }
}

/** A stable pattern for audio that cannot be measured. */
function pattern(seed: string) {
    let value = 2166136261;
    for (const letter of seed) value = Math.imul(value ^ letter.charCodeAt(0), 16777619);
    return Array.from({ length: BARS }, () => {
        value = Math.imul(value ^ (value >>> 13), 1540483477);
        return 0.2 + ((value >>> 0) % 100) / 140;
    });
}

async function measure(src: string): Promise<number[] | null> {
    try {
        const response = await fetch(src, { credentials: 'same-origin' });
        if (!response.ok || Number(response.headers.get('content-length') ?? 0) > DECODE_LIMIT) return null;
        const data = await response.arrayBuffer();
        if (data.byteLength > DECODE_LIMIT) return null;
        const audio = await new window.OfflineAudioContext(1, 1, 44100).decodeAudioData(data);
        const samples = audio.getChannelData(0);
        const size = Math.floor(samples.length / BARS);
        if (size < 1) return null;
        const peaks = Array.from({ length: BARS }, (_, bar) => {
            let sum = 0;
            for (let index = bar * size; index < (bar + 1) * size; index++) sum += Math.abs(samples[index] ?? 0);
            return sum / size;
        });
        const top = Math.max(...peaks) || 1;
        return peaks.map(peak => Math.max(0.12, peak / top));
    } catch {
        return null;
    }
}

/**
 * The chat's own player for audio, voice and video messages, and the media
 * viewer. The browser's controls are never shown.
 */
export function wirechatPlayer() {
    const stops: Stop[] = [];
    let hide: number | undefined;
    let bars: HTMLElement[] = [];
    let pointer = 'mouse';
    // Read in init(): under an event of the <audio>, $el is that element and not the player.
    let root: HTMLElement | undefined;
    let message: string | undefined;
    const place = keepPlace(() => root?.closest<HTMLElement>('[data-wc-resume-scope]')?.dataset.wcResumeScope);

    const listen = (target: EventTarget, type: string, handler: (event: Event) => void) => {
        target.addEventListener(type, handler);
        stops.push(() => target.removeEventListener(type, handler));
    };

    return component<unknown, { $refs: { media?: HTMLMediaElement; video?: HTMLVideoElement; wave?: HTMLElement } }>()({
        playing: false,
        failed: false,
        muted: false,
        volume: 1,
        time: 0,
        length: 0,
        buffered: 0,
        rate: 1,
        idle: false,
        /** An incoming voice message that was not listened to in this browser. */
        unplayed: false,
        /** The element played: its own, or the viewer's video. */
        element(): HTMLMediaElement | undefined {
            return this.$refs.media ?? this.$refs.video;
        },
        init() {
            // Browsers report no duration for recorded WebM, so the stored one is used.
            root = this.$el;
            this.length = Number(this.$el.dataset?.duration) || 0;
            this.rate = storedRate();
            const follow = (rate: number) => { this.rate = rate; };
            speeds.add(follow);
            stops.push(() => speeds.delete(follow));
            const media = this.element();
            // A video shared with the viewer is not inside this component: listen here.
            if (media && this.$el.dataset?.wcAttach !== undefined) this.attach(media);
            // The file may have loaded, or failed, before Alpine started.
            if (media?.error) this.failed = true;
            else if (media && media.readyState >= 1) this.onMetadata();
            message = this.$el.dataset?.unplayed;
            this.unplayed = Boolean(message) && !listened().includes(message!);
            const wave = this.$refs.wave;
            // The server prints the bars; a player built in the browser draws its own.
            if (wave?.children?.length) {
                bars = Array.from(wave.children) as HTMLElement[];
                this.paint();
            } else if (wave) this.draw(pattern(media?.dataset.wcMediaSrc ?? ''));
        },
        destroy() {
            stops.splice(0).forEach(stop => stop());
            window.clearTimeout(hide);
            this.element()?.pause();
        },
        attach(media: HTMLMediaElement) {
            listen(media, 'play', () => { this.onPlay(); this.wake(); });
            listen(media, 'pause', () => { this.onPause(); this.wake(); place.save(media, true); });
            listen(media, 'timeupdate', () => { this.onTime(); place.save(media); });
            listen(media, 'loadedmetadata', () => place.restore(media));
            listen(media, 'progress', () => this.onProgress());
            listen(media, 'loadedmetadata', () => this.onMetadata());
            listen(media, 'durationchange', () => this.onMetadata());
            listen(media, 'volumechange', () => this.onVolume());
            listen(media, 'error', () => { if (media.getAttribute('src')) this.failed = true; });
            listen(media, 'emptied', () => {
                this.playing = this.failed = false;
                this.time = this.length = this.buffered = 0;
                this.wake();
            });
            const surface = this.$el.closest('dialog');
            if (surface) {
                listen(surface, 'keydown', event => this.shortcut(event as KeyboardEvent));
                listen(surface, 'pointerdown', event => { pointer = (event as PointerEvent).pointerType; });
                // A finger that jitters while tapping is not a mouse looking for the controls.
                listen(surface, 'pointermove', event => { if ((event as PointerEvent).pointerType !== 'touch') this.wake(); });
            }
        },
        onMetadata() {
            const media = this.element();
            if (!media) return;
            if (Number.isFinite(media.duration) && media.duration > 0) this.length = media.duration;
            else if (!this.length) this.length = Number(root?.dataset?.duration) || 0;
            // A video codec the browser cannot decode leaves only the sound.
            if (typeof HTMLVideoElement !== 'undefined' && media instanceof HTMLVideoElement && media.videoWidth === 0) this.failed = true;
        },
        onTime() {
            this.time = this.element()?.currentTime ?? 0;
            if (this.time > this.length) this.length = this.time;
            this.paint();
        },
        onProgress() {
            const ranges = this.element()?.buffered;
            if (ranges?.length) this.buffered = ranges.end(ranges.length - 1);
        },
        onVolume() {
            const media = this.element();
            if (!media) return;
            this.muted = media.muted;
            this.volume = media.volume;
        },
        onPlay() {
            const media = this.element();
            this.playing = true;
            this.rate = storedRate();
            // A silent loop of a video message disturbs nobody.
            if (media?.muted && media.dataset?.wcLoop !== undefined) return;
            if (media) media.playbackRate = this.rate;
            pauseOthers(media);
            if (this.unplayed && message) {
                this.unplayed = false;
                remember(message);
            }
        },
        onEnded() {
            this.onPause();
            this.seekTo(0);
        },
        started() {
            return this.playing || this.time > 0;
        },
        /** A video message with sound, not its silent loop. */
        sounding() {
            return this.playing && !this.muted;
        },
        loopSilently() {
            const media = this.element();
            if (!media || !media.paused || window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) return;
            media.muted = this.muted = true;
            media.loop = true;
            media.play().catch(() => {});
        },
        stopLoop() {
            const media = this.element();
            if (!media) return;
            media.pause();
            media.muted = this.muted = true;
        },
        async toggleSound() {
            const media = this.element();
            if (!media) return;
            if (this.sounding()) {
                media.muted = this.muted = true;
                media.loop = true;
                return;
            }
            media.muted = this.muted = false;
            media.loop = false;
            media.currentTime = 0;
            pauseOthers(media);
            try {
                await media.play();
                this.onPlay();
            } catch (reason) {
                if (!media.isConnected || (reason instanceof DOMException && reason.name === 'AbortError')) return;
                this.failed = true;
            }
        },
        onNoteEnded() {
            this.onPause();
            this.time = 0;
            this.loopSilently();
        },
        noteLabel() {
            return this.sounding() ? clock(this.time) : this.total();
        },
        /** The length, or nothing while it is not known: never a "0:00" for a sound. */
        total() {
            return this.length > 0 ? clock(this.length) : '';
        },
        onPause() {
            this.playing = false;
        },
        onError() {
            this.failed = true;
        },
        pausePlayback() {
            this.element()?.pause();
        },
        async togglePlayback() {
            const media = this.element();
            if (!media) return;
            if (!media.paused) {
                media.pause();
                return;
            }
            try {
                await media.play();
            } catch (reason) {
                // Scrolling away or closing the widget can interrupt play().
                if (!media.isConnected || (reason instanceof DOMException && reason.name === 'AbortError')) return;
                this.failed = true;
            }
        },
        /** On touch a tap shows or hides the controls; a click plays or pauses. */
        tap() {
            if (pointer === 'touch') {
                if (this.idle) this.wake();
                else {
                    window.clearTimeout(hide);
                    this.idle = true;
                }
                return;
            }
            void this.togglePlayback();
            this.wake();
        },
        seek(event: Event) {
            if (!(event.target instanceof HTMLInputElement)) return;
            this.seekTo(Number(event.target.value));
        },
        seekTo(time: number) {
            const media = this.element();
            if (!media) return;
            this.time = Math.max(0, Math.min(time, this.length || time));
            media.currentTime = this.time;
            this.paint();
        },
        cycleRate() {
            this.rate = RATES[(RATES.indexOf(this.rate) + 1) % RATES.length] ?? 1;
            try {
                window.localStorage.setItem('wirechat.rate', String(this.rate));
            } catch {
                // Private browsing: the choice lasts for this player.
            }
            const media = this.element();
            if (media) media.playbackRate = this.rate;
            const rate = this.rate;
            speeds.forEach(follow => follow(rate));
        },
        rateLabel() {
            return this.rate + 'x';
        },
        toggleMute() {
            const media = this.element();
            if (!media) return;
            media.muted = !media.muted;
            this.muted = media.muted;
        },
        setVolume(event: Event) {
            const media = this.element();
            if (!media || !(event.target instanceof HTMLInputElement)) return;
            media.volume = Number(event.target.value);
            media.muted = media.volume === 0;
            this.onVolume();
        },
        shownVolume() {
            return this.muted ? 0 : this.volume;
        },
        /** Shows the controls, and hides them again while the video runs on. */
        wake() {
            window.clearTimeout(hide);
            this.idle = false;
            if (this.playing) hide = window.setTimeout(() => { this.idle = this.playing; }, 2500);
        },
        shortcut(event: KeyboardEvent) {
            const media = this.element();
            // Buttons and sliders keep their own keys.
            if (!media?.getAttribute('src') || (event.target instanceof Element && event.target.closest('button, input, a'))) return;
            const key = event.key.toLowerCase();
            if (key === ' ' || key === 'k') void this.togglePlayback();
            else if (key === 'm') this.toggleMute();
            else if (key === 'j') this.seekTo(this.time - 10);
            else if (key === 'l') this.seekTo(this.time + 10);
            else return;
            event.preventDefault();
            this.wake();
        },
        percent(value: number) {
            return (this.length > 0 ? Math.min(100, value / this.length * 100) : 0) + '%';
        },
        progressStyle() {
            return { '--wc-progress': this.percent(this.time), '--wc-buffered': this.percent(this.buffered) };
        },
        ringOffset() {
            return String(100 - (this.length > 0 ? Math.min(100, this.time / this.length * 100) : 0));
        },
        /** The length alone before playing, then the position beside it. */
        timeLabel() {
            if (!this.playing && !(this.time > 0)) return this.total();
            return this.length > 0 ? clock(this.time) + ' / ' + clock(this.length) : clock(this.time);
        },
        elapsedLabel() {
            return this.playing || this.time > 0 ? clock(this.time) : this.total();
        },
        draw(peaks: number[]) {
            const wave = this.$refs.wave;
            if (!wave) return;
            bars = peaks.map(peak => {
                const bar = document.createElement('span');
                bar.style.height = Math.round(peak * 100) + '%';
                return bar;
            });
            wave.replaceChildren(...bars);
            this.paint();
        },
        paint() {
            const played = this.length > 0 ? this.time / this.length * bars.length : 0;
            bars.forEach((bar, index) => bar.toggleAttribute('data-played', index < played));
        },
        /** Measured once the message is on screen, and once for each file. */
        async loadWave() {
            const media = this.element();
            const src = media?.currentSrc || media?.getAttribute('src') || media?.dataset.wcMediaSrc;
            if (!src || !this.$refs.wave || typeof window.OfflineAudioContext !== 'function') return;
            let wave = waves.get(src);
            if (!wave) waves.set(src, wave = measure(src));
            const peaks = await wave;
            if (peaks && this.$el.isConnected) this.draw(peaks);
        },
    });
}
