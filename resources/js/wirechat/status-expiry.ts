import { component } from './alpine';

// setTimeout() cannot wait longer than this.
const LONGEST = 2 ** 31 - 1;

/** Calls back when a status with so many milliseconds left runs out. Returns the way to stop waiting. */
export function whenStatusEnds(milliseconds: number, ended: () => void) {
    const end = Date.now() + milliseconds;
    let timer: number | undefined;
    const wait = () => {
        const left = end - Date.now();

        if (left <= 0) ended();
        else timer = window.setTimeout(wait, Math.min(left, LONGEST));
    };

    wait();

    return () => window.clearTimeout(timer);
}

/** Takes a status off an open screen when it runs out. */
export function wirechatStatusExpiry() {
    let stop: (() => void) | undefined;

    return component()({
        init() {
            stop = whenStatusEnds(Number(this.$el.dataset.left), () => {
                this.$el.hidden = true;
                // The viewer's own controls show something else without it.
                this.$dispatch('wc-status-ended', {});
            });
        },

        destroy() {
            stop?.();
        },
    });
}
