import { component } from './alpine';
import { disposer } from './disposer';
import { clock, pauseOthers } from './media';
import type { SendWindow } from './undo-send';

type Kind = 'voice' | 'video';
type Stage = 'idle' | 'starting' | 'ready' | 'recording' | 'paused' | 'stopping' | 'preview' | 'sending';
type Message = 'denied' | 'noDevice' | 'unsupported' | 'insecure' | 'failed' | 'tooLarge' | 'tooLong' | 'camera' | 'microphone';

interface Limit {
    maxSeconds: number;
    maxBytes: number;
}

export interface RecorderOptions {
    voice: Limit | null;
    video: Limit | null;
    messages: Record<Message, string>;
}

interface Device {
    id: string;
    label: string;
}

interface Wire {
    upload(field: 'recording', file: File, done: () => void, failed: () => void, progress: (event: CustomEvent<{ progress: number }>) => void, cancelled: () => void): void;
    cancelUpload(field: 'recording'): void;
    sendVoiceMessage(duration: number, token: string): Promise<boolean>;
    sendVideoMessage(duration: number, token: string): Promise<boolean>;
}

// MP4 first where the browser can encode AAC and H.264, as every device plays it.
const types: Record<Kind, string[]> = {
    voice: ['audio/mp4;codecs=mp4a.40.2', 'audio/webm;codecs=opus', 'audio/webm', 'audio/ogg;codecs=opus', 'audio/mp4'],
    video: ['video/mp4;codecs=avc1.42E01E,mp4a.40.2', 'video/webm;codecs=vp9,opus', 'video/webm;codecs=vp8,opus', 'video/webm', 'video/mp4'],
};

// A target of about 32 MB for two minutes of video.
const bitrates: Record<Kind, MediaRecorderOptions> = {
    voice: { audioBitsPerSecond: 64_000 },
    video: { audioBitsPerSecond: 96_000, videoBitsPerSecond: 2_000_000 },
};

/** crypto.randomUUID() needs a secure context, which choosing a video file does not. */
function uuid() {
    const bytes = crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6]! & 0x0f) | 0x40;
    bytes[8] = (bytes[8]! & 0x3f) | 0x80;
    const hex = Array.from(bytes, byte => byte.toString(16).padStart(2, '0')).join('');
    return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
}

/** Loudness of a block of samples around 128, from 0 to 1. Speech is quiet, so it is raised. */
function loudness(samples: Uint8Array) {
    let sum = 0;
    for (const sample of samples) sum += ((sample - 128) / 128) ** 2;
    return Math.min(1, Math.sqrt(sum / samples.length) * 4);
}

/** The newest levels as bars, the latest at the right edge. */
function paintLevels(canvas: HTMLCanvasElement, levels: number[]) {
    const context = canvas.getContext('2d');
    const width = canvas.clientWidth;
    const height = canvas.clientHeight;
    if (!context || !width || !height) return;
    const scale = window.devicePixelRatio || 1;
    if (canvas.width !== Math.round(width * scale)) canvas.width = Math.round(width * scale);
    if (canvas.height !== Math.round(height * scale)) canvas.height = Math.round(height * scale);
    context.setTransform(scale, 0, 0, scale, 0, 0);
    context.clearRect(0, 0, width, height);
    context.fillStyle = getComputedStyle(canvas).color;
    const bars = Math.floor(width / 5);
    levels.splice(0, Math.max(0, levels.length - bars));
    levels.forEach((level, index) => {
        const bar = Math.max(2, level * height);
        context.fillRect(width - (levels.length - index) * 5, (height - bar) / 2, 3, bar);
    });
}

/** The length of a chosen video, or 0 when this browser cannot read it. */
function videoLength(file: Blob) {
    return new Promise<number>(resolve => {
        const probe = document.createElement('video');
        const url = URL.createObjectURL(file);
        const done = (seconds: number) => {
            clearTimeout(timeout);
            probe.removeAttribute('src');
            URL.revokeObjectURL(url);
            resolve(Number.isFinite(seconds) ? seconds : 0);
        };
        const timeout = setTimeout(() => done(0), 3000);
        probe.preload = 'metadata';
        probe.onloadedmetadata = () => done(probe.duration);
        probe.onerror = () => done(0);
        probe.src = url;
    });
}

/**
 * Records a voice or video message. Nothing leaves the browser before send(),
 * and the camera and microphone are released as soon as recording ends.
 */
export function wirechatRecorder(options: RecorderOptions) {
    // Kept out of the reactive state: these are live browser objects.
    // Each reset invalidates callbacks and pending sends from earlier takes.
    let revision = 0;
    let activeStream: MediaStream | null = null;
    let activeRecorder: MediaRecorder | null = null;
    let previewBlob: Blob | null = null;
    let sendToken = '';
    let clipDuration = 0;
    let recordedMs = 0;
    let startedAt = 0;
    let ticker = 0;
    let uploading = false;
    let meterContext: AudioContext | null = null;
    let meterFrame = 0;
    const stops = disposer();

    return component<Wire, SendWindow & { $refs: { live: HTMLVideoElement; capture: HTMLInputElement } }>()({
        kind: 'voice' as Kind,
        stage: 'idle' as Stage,
        error: '',
        confirming: false,
        metering: false,
        seconds: 0,
        progress: 0,
        previewUrl: '',
        cameras: [] as Device[],
        microphones: [] as Device[],
        camera: '',
        microphone: '',
        host: null as HTMLElement | null,

        init() {
            this.host = this.$el;
            const leave = () => this.discard();
            stops.on(document, 'livewire:navigating', leave);
            stops.on(window, 'pagehide', leave);
        },
        destroy() {
            stops.dispose();
            this.discard();
        },
        busy() {
            return this.stage !== 'idle';
        },
        live() {
            return this.kind === 'video' && ['ready', 'recording', 'paused'].includes(this.stage);
        },
        timeLabel() {
            const limit = options[this.kind];
            return clock(this.seconds) + (limit ? ' / ' + clock(limit.maxSeconds) : '');
        },
        fail(message: Message) {
            this.discard();
            this.error = options.messages[message];
        },
        /** A picture of the microphone level. Its failure must leave the recording alone. */
        startMeter(stream: MediaStream) {
            this.stopMeter();
            try {
                const context = new AudioContext();
                meterContext = context;
                const analyser = context.createAnalyser();
                analyser.fftSize = 512;
                // Not connected to the speakers, which would play the microphone back.
                context.createMediaStreamSource(stream).connect(analyser);
                void context.resume().catch(() => {});
                const samples = new Uint8Array(analyser.fftSize);
                const levels: number[] = [];
                let drawn = -Infinity;
                const draw = (now: number) => {
                    if (meterContext !== context) return;
                    meterFrame = requestAnimationFrame(draw);
                    if (this.stage !== 'recording' || now - drawn < 80) return;
                    drawn = now;
                    try {
                        analyser.getByteTimeDomainData(samples);
                        levels.push(loudness(samples));
                        const canvas = this.host?.querySelector<HTMLCanvasElement>('[data-wc-wave]');
                        if (canvas) paintLevels(canvas, levels);
                    } catch {
                        this.stopMeter();
                    }
                };
                meterFrame = requestAnimationFrame(draw);
                this.metering = true;
            } catch {
                this.stopMeter();
            }
        },
        stopMeter() {
            const context = meterContext;
            meterContext = null;
            this.metering = false;
            if (!context) return;
            cancelAnimationFrame(meterFrame);
            try {
                void context.close().catch(() => {});
            } catch {
                // Already closed.
            }
        },
        releaseStream() {
            this.stopMeter();
            clearInterval(ticker);
            activeStream?.getTracks().forEach(track => track.stop());
            activeStream = null;
            const video = this.host?.querySelector<HTMLVideoElement>('[data-wc-live]');
            if (video) video.srcObject = null;
        },
        /** Forget the recording and release the devices. */
        discard() {
            revision++;
            if (uploading) this.$wire.cancelUpload('recording');
            uploading = false;
            const recorder = activeRecorder;
            activeRecorder = null;
            if (recorder && recorder.state !== 'inactive') recorder.stop();
            this.releaseStream();
            if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
            previewBlob = null;
            this.previewUrl = '';
            this.seconds = 0;
            this.progress = 0;
            this.stage = 'idle';
            this.error = '';
            this.confirming = false;
        },
        /** The Delete button. A recording that holds something is only discarded after a yes. */
        askDelete() {
            if (this.stage === 'idle' || this.stage === 'starting' || this.stage === 'ready') return this.discard();
            this.confirming = true;
            this.$nextTick(() => this.host?.querySelector<HTMLElement>('[data-wc-keep]')?.focus());
        },
        keepRecording() {
            this.confirming = false;
            this.$nextTick(() => this.host?.querySelector<HTMLElement>('[data-wc-delete]')?.focus());
        },
        dismiss(event: KeyboardEvent) {
            // Escape must not throw a finished recording away, nor close the widget under it.
            if (this.stage === 'idle' && !this.error) return;
            event.stopPropagation();
            if (this.confirming) return this.keepRecording();
            if (this.stage === 'idle' || this.stage === 'ready' || this.stage === 'starting') this.discard();
        },
        async openRecorder(kind: Kind) {
            if (this.stage !== 'idle' || !options[kind]) return;
            this.kind = kind;
            this.error = '';
            // Phones record with their own camera application.
            if (kind === 'video' && window.matchMedia('(pointer: coarse)').matches) {
                this.$refs.capture.click();
                return;
            }
            if (!window.isSecureContext) return this.fail('insecure');
            if (!navigator.mediaDevices?.getUserMedia || !window.MediaRecorder) return this.fail('unsupported');
            if (await this.acquire() && kind === 'voice') this.record();
        },
        async acquire() {
            const generation = ++revision;
            const video = this.kind === 'video';
            this.stage = 'starting';
            let stream: MediaStream;
            try {
                stream = await navigator.mediaDevices.getUserMedia({
                    audio: this.microphone ? { deviceId: { exact: this.microphone } } : true,
                    video: video && (this.camera
                        ? { deviceId: { exact: this.camera }, width: { ideal: 1280 }, height: { ideal: 720 } }
                        : { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 720 } }),
                });
            } catch (reason) {
                if (generation !== revision) return false;
                const name = reason instanceof DOMException ? reason.name : '';
                this.fail(name === 'NotAllowedError' || name === 'SecurityError' ? 'denied'
                    : ['NotFoundError', 'NotReadableError', 'OverconstrainedError'].includes(name) ? 'noDevice' : 'failed');
                return false;
            }
            // The chat was closed or the recording discarded while the browser was asking.
            if (generation !== revision || !this.host?.isConnected) {
                stream.getTracks().forEach(track => track.stop());
                return false;
            }
            activeStream = stream;
            this.stage = 'ready';
            this.watchStream();
            if (video) {
                const live = this.host.querySelector<HTMLVideoElement>('[data-wc-live]');
                if (live) {
                    live.srcObject = stream;
                    live.muted = true;
                    void live.play().catch(() => {});
                }
                void this.listDevices(stream, generation);
            }
            return true;
        },
        async listDevices(stream: MediaStream, generation: number) {
            const devices = await navigator.mediaDevices.enumerateDevices().catch(() => []);
            if (generation !== revision) return;
            const list = (kind: MediaDeviceKind, label: string) => devices.filter(device => device.kind === kind && device.deviceId)
                .map((device, index) => ({ id: device.deviceId, label: device.label || label.replace(':number', String(index + 1)) }));
            this.cameras = list('videoinput', options.messages.camera);
            this.microphones = list('audioinput', options.messages.microphone);
            const camera = stream.getVideoTracks()[0]?.getSettings().deviceId ?? '';
            const microphone = stream.getAudioTracks()[0]?.getSettings().deviceId ?? '';
            // The options must exist before a select can show its value.
            this.$nextTick(() => {
                if (generation !== revision) return;
                this.camera = camera;
                this.microphone = microphone;
            });
        },
        async chooseDevice(field: 'camera' | 'microphone', event: Event) {
            if (this.stage !== 'ready' || !(event.target instanceof HTMLSelectElement)) return;
            this[field] = event.target.value;
            this.releaseStream();
            await this.acquire();
        },
        watchStream() {
            clearInterval(ticker);
            ticker = window.setInterval(() => this.tick(), 200);
        },
        tick() {
            // A closed widget or another open chat hides this one without destroying it.
            if (this.host?.checkVisibility && !this.host.checkVisibility()) {
                if (this.stage === 'recording' || this.stage === 'paused') this.stop();
                else this.discard();
                return;
            }
            if (this.stage !== 'recording') return;
            const limit = options[this.kind]!;
            this.seconds = Math.min(limit.maxSeconds, (recordedMs + performance.now() - startedAt) / 1000);
            if (this.seconds >= limit.maxSeconds) this.stop();
        },
        record() {
            if (this.stage !== 'ready' || !activeStream) return;
            const limit = options[this.kind]!;
            const generation = revision;
            const chunks: Blob[] = [];
            let bytes = 0;
            let recorder: MediaRecorder;
            try {
                const mimeType = types[this.kind].find(type => MediaRecorder.isTypeSupported(type));
                recorder = new MediaRecorder(activeStream, { ...bitrates[this.kind], ...(mimeType ? { mimeType } : {}) });
                recorder.ondataavailable = event => {
                    if (generation !== revision || !event.data.size) return;
                    chunks.push(event.data);
                    bytes += event.data.size;
                    // The bitrate is only a target, so stop before the file grows too large.
                    if (bytes >= limit.maxBytes * 0.95) this.stop();
                };
                recorder.onstop = () => {
                    if (generation !== revision) return;
                    activeRecorder = null;
                    this.releaseStream();
                    const blob = new Blob(chunks, { type: (recorder.mimeType || chunks[0]?.type || '').split(';')[0] ?? '' });
                    if (!blob.size) return this.fail('failed');
                    if (blob.size > limit.maxBytes) return this.fail('tooLarge');
                    this.keep(blob, clipDuration);
                };
                recorder.onerror = () => {
                    if (activeRecorder === recorder) this.fail('failed');
                };
                recorder.start(1000);
            } catch {
                return this.fail('unsupported');
            }
            activeRecorder = recorder;
            recordedMs = 0;
            startedAt = performance.now();
            this.seconds = 0;
            this.stage = 'recording';
            this.startMeter(activeStream);
        },
        pause() {
            if (this.stage !== 'recording') return;
            activeRecorder?.pause();
            recordedMs += performance.now() - startedAt;
            this.stage = 'paused';
        },
        resume() {
            if (this.stage !== 'paused') return;
            activeRecorder?.resume();
            startedAt = performance.now();
            this.stage = 'recording';
        },
        stop() {
            const recorder = activeRecorder;
            if (!recorder || recorder.state === 'inactive') return;
            const elapsed = (recordedMs + (this.stage === 'recording' ? performance.now() - startedAt : 0)) / 1000;
            clipDuration = Math.min(options[this.kind]!.maxSeconds, elapsed);
            this.stage = 'stopping';
            this.stopMeter();
            recorder.stop();
        },
        keep(blob: Blob, duration: number) {
            previewBlob = blob;
            clipDuration = duration;
            sendToken = uuid();
            this.seconds = duration;
            this.previewUrl = URL.createObjectURL(blob);
            this.stage = 'preview';
        },
        async retake() {
            const kind = this.kind;
            this.discard();
            await this.openRecorder(kind);
        },
        /** A video from the phone's camera, chosen through the file input. */
        async captured(event: Event) {
            const input = event.target;
            if (!(input instanceof HTMLInputElement)) return;
            const file = input.files?.[0];
            input.value = '';
            const limit = options.video;
            if (!file || !limit || this.stage !== 'idle') return;
            this.kind = 'video';
            this.error = '';
            if (file.size > limit.maxBytes) return this.fail('tooLarge');
            const generation = ++revision;
            this.stage = 'starting';
            const duration = await videoLength(file);
            if (generation !== revision) return;
            if (duration > limit.maxSeconds + 1) return this.fail('tooLong');
            this.keep(file, duration);
        },
        // Livewire parses the whole chat on every update. Creating this
        // player only on preview keeps videos out of template documents.
        mountVideoPreview(host: HTMLElement) {
            if (this.kind !== 'video' || !this.previewUrl) return;
            const video = document.createElement('video');
            // No browser controls: the picture itself plays and pauses.
            video.tabIndex = 0;
            video.setAttribute('role', 'button');
            const toggle = () => { if (video.paused) void video.play().catch(() => {}); else video.pause(); };
            video.addEventListener('click', toggle);
            video.addEventListener('keydown', event => {
                if (event.key !== 'Enter' && event.key !== ' ') return;
                event.preventDefault();
                toggle();
            });
            video.setAttribute('playsinline', '');
            video.preload = 'metadata';
            video.setAttribute('disablepictureinpicture', '');
            video.setAttribute('aria-label', `${host.dataset.playLabel}: ${host.dataset.previewLabel}`);
            video.setAttribute('dusk', 'recorder-video-preview');
            video.className = 'mx-auto aspect-square w-56 cursor-pointer rounded-full bg-black object-cover';
            video.textContent = host.textContent;
            host.replaceChildren(video);
            video.src = this.previewUrl;
        },
        onPreviewPlay(event: Event) {
            pauseOthers(event.target);
        },
        async send() {
            const blob = previewBlob;
            if (this.stage !== 'preview' || !blob) return;
            const generation = revision;
            const wait = this.waitBeforeSend?.(() => this.stage === 'preview' && !this.confirming
                && revision === generation && previewBlob === blob);
            if (wait && !await wait) return;
            const voice = this.kind === 'voice';
            this.stage = 'sending';
            this.error = '';
            this.progress = 0;
            const subtype = blob.type.split('/')[1] ?? '';
            const extension = subtype === 'mp4' ? (voice ? 'm4a' : 'mp4') : subtype === 'quicktime' ? 'mov' : subtype || 'webm';
            const name = blob instanceof File ? blob.name : (voice ? 'voice-message.' : 'video-message.') + extension;
            const file = blob instanceof File ? blob : new File([blob], name, { type: blob.type });
            try {
                uploading = true;
                await new Promise<void>((resolve, reject) => this.$wire.upload('recording', file, resolve, reject, event => {
                    if (generation === revision) this.progress = event.detail.progress;
                }, reject));
                if (generation !== revision) return;
                uploading = false;
                const sent = voice
                    ? await this.$wire.sendVoiceMessage(clipDuration, sendToken)
                    : await this.$wire.sendVideoMessage(clipDuration, sendToken);
                if (generation !== revision) return;
                if (sent === true) return this.discard();
            } catch {
                // Livewire has already reported the failure.
                if (generation !== revision) return;
                uploading = false;
            }
            // Kept for another try under the same token, which cannot send it twice.
            this.stage = 'preview';
            this.error = options.messages.failed;
        },
    });
}
