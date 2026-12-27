import { component } from './alpine';
import { pauseOthers, tryPlay } from './media';

export function wirechatVideo() {
    return component<unknown, { $refs: { player: HTMLVideoElement } }>()({
        playing: false,
        muted: false,
        failed: false,
        init() {
            // The file may have failed before Alpine started.
            if (this.$refs.player?.error) this.failed = true;
        },
        onPlay() {
            this.playing = true;
            pauseOthers(this.$refs.player);
        },
        onError() {
            this.failed = true;
        },
        async togglePlayback(error: string) {
            const player = this.$refs.player;
            if (!player.paused) {
                player.pause();
                return;
            }
            await tryPlay(player, () => this.$dispatch('wirechat-toast', { type: 'error', message: error }));
        },
        toggleMute() {
            const player = this.$refs.player;
            player.muted = !player.muted;
            this.muted = player.muted;
        },
    });
}
