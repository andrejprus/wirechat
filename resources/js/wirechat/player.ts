import { component } from './alpine';
import { clock, pauseOthers } from './media';

/** The player of a recorded voice or video message. */
export function wirechatPlayer() {
    return component<unknown, { $refs: { media: HTMLMediaElement } }>()({
        playing: false,
        failed: false,
        time: 0,
        length: 0,
        init() {
            // Browsers report no duration for recorded WebM, so the stored one is used.
            this.length = Number(this.$el.dataset.duration) || 0;
            // The file may have loaded, or failed, before Alpine started.
            const media = this.$refs.media;
            if (media?.error) this.failed = true;
            else if (media && media.readyState >= 1) this.onMetadata();
        },
        destroy() {
            this.$refs.media?.pause();
        },
        onMetadata() {
            const media = this.$refs.media;
            if (Number.isFinite(media.duration) && media.duration > 0) this.length = media.duration;
            // A video codec the browser cannot decode leaves only the sound.
            if (media instanceof HTMLVideoElement && media.videoWidth === 0) this.failed = true;
        },
        onTime() {
            this.time = this.$refs.media.currentTime;
            if (this.time > this.length) this.length = this.time;
        },
        onPlay() {
            this.playing = true;
            pauseOthers(this.$refs.media);
        },
        onPause() {
            this.playing = false;
        },
        onError() {
            this.failed = true;
        },
        pausePlayback() {
            this.$refs.media.pause();
        },
        async togglePlayback() {
            const media = this.$refs.media;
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
        seek(event: Event) {
            if (!(event.target instanceof HTMLInputElement)) return;
            this.time = Number(event.target.value);
            this.$refs.media.currentTime = this.time;
        },
        timeLabel() {
            return clock(this.time) + ' / ' + clock(this.length);
        },
    });
}
