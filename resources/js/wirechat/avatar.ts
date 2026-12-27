import { component } from './alpine';

// Each keyed image owns its loading state. A replaced image cannot hide the
// fallback for its successor, even when the previous request finishes late.
export function wirechatAvatar() {
    return component()({
        loaded: false,
        init() {
            this.syncAvatar();
        },
        syncAvatar() {
            const image = this.$el;
            this.loaded = image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0;
        },
    });
}
