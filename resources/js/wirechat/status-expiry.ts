import { component } from './alpine';

// setTimeout() cannot wait longer than this.
const LONGEST = 2 ** 31 - 1;

/** Takes a status off an open screen when it runs out. */
export function wirechatStatusExpiry() {
    let timer: number | undefined;

    return component()({
        init() {
            const end = Date.now() + Number(this.$el.dataset.left);
            const wait = () => {
                const left = end - Date.now();

                if (left <= 0) {
                    this.$el.hidden = true;
                    // The viewer's own controls show something else without it.
                    this.$dispatch('wc-status-ended', {});
                    return;
                }

                timer = window.setTimeout(wait, Math.min(left, LONGEST));
            };

            wait();
        },

        destroy() {
            window.clearTimeout(timer);
        },
    });
}
