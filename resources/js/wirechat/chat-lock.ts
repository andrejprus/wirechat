import { component } from './alpine';
import { invalidateHistory } from './access';

/** How often an open chat with a PIN says whether it is still being used. */
const BEAT = 30_000;

const USE = ['pointerdown', 'keydown', 'wheel', 'touchstart'] as const;

/** The PIN and password forms: what is typed is sent once and cleared, never bound to the component. */
export function wirechatPinForm() {
    return component<Record<string, (...values: string[]) => Promise<void>>>()({
        forgot: false,
        busy: false,

        init() {
            this.$nextTick(() => this.focusFirst());
        },

        focusFirst() {
            [...this.$root.querySelectorAll('input')].find(input => input.offsetParent !== null)?.focus();
        },

        toggle() {
            this.forgot = !this.forgot;
            this.$nextTick(() => this.focusFirst());
        },

        digits(event: Event) {
            const input = event.target as HTMLInputElement;
            input.value = input.value.replace(/\D/g, '');
        },

        async submit(event: Event) {
            const form = event.target as HTMLFormElement;
            if (this.busy) return;
            this.busy = true;
            try {
                await this.$wire[form.dataset.method!]!(...[...form.querySelectorAll('input')].map(input => input.value));
            } finally {
                form.reset();
                this.busy = false;
                this.$nextTick(() => form.querySelector('input')?.focus());
            }
        },
    });
}

/**
 * Stands in an open chat that has a PIN. Use of the page keeps it open; without
 * use the server closes it, and the next question here takes it off the screen.
 */
export function wirechatChatLock() {
    let timer: number | undefined;
    let listening: AbortController | undefined;
    let used = false;

    return component<{ keepChatUnlocked(): Promise<void>; checkChatLock(): Promise<void> }>()({
        init() {
            listening = new AbortController();
            const options = { signal: listening.signal, capture: true, passive: true };
            for (const name of USE) window.addEventListener(name, () => { used = true; }, options);
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') void this.$wire.checkChatLock();
            }, { signal: listening.signal });
            // A page restored from memory must not show what has closed since.
            invalidateHistory();
            timer = window.setInterval(() => {
                const active = used;
                used = false;
                void (active ? this.$wire.keepChatUnlocked() : this.$wire.checkChatLock());
            }, BEAT);
        },

        destroy() {
            window.clearInterval(timer);
            listening?.abort();
        },
    });
}
