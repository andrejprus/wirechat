// The picker is shared by photo editors and message composers on this page.
import type { Database, Picker } from 'emoji-picker-element';
import { component } from './alpine';
import { localScript } from './local-script';

declare const __WIRECHAT_PICKER_VERSION__: string;

const PATIENCE = 20000;
const registered = () => customElements.get('emoji-picker');
const load = localScript(() => 'emoji/picker.min.js?v=' + __WIRECHAT_PICKER_VERSION__, registered);

/** A host may register its own picker, which then takes precedence. */
export const emojiPickerReady = () => !!registered();

export async function loadEmojiPicker(): Promise<void> {
    if (!emojiPickerReady()) await load();
}

/**
 * Tells when the emoji of a mounted picker are on screen, or that they will not come.
 * A late success still counts after patience ran out. Returns how to stop watching.
 */
export function watchEmojiPicker(picker: Picker, settle: (shown: boolean) => void): () => void {
    const root = picker.shadowRoot;
    const database = (picker as Picker & { database?: Database }).database;
    // A picker of the host has no parts to watch.
    if (!root || !database) {
        settle(true);
        return () => {};
    }
    let stopped = false;
    const stop = () => {
        stopped = true;
        observer.disconnect();
        clearTimeout(stalled);
    };
    const check = () => {
        // The second condition is the picker's own final word, which must be readable.
        const unsupported = picker.i18n.emojiUnsupportedMessage;
        if (stopped || !(root.querySelector('.tabpanel:not(.gone) button.emoji')
            || root.querySelector('.message:not(.gone)')?.textContent === unsupported)) return;
        stop();
        settle(true);
    };
    const observer = new MutationObserver(check);
    observer.observe(root, { subtree: true, childList: true, attributes: true, attributeFilter: ['class'] });
    const stalled = setTimeout(() => settle(false), PATIENCE);
    database.ready().then(check, () => {
        if (stopped) return;
        stop();
        settle(false);
    });
    check();
    return stop;
}

/** Share the script, but keep the message and photo pickers' searches and lifetimes separate. */
export function emojiPicker() {
    let disposed = false;
    let stopWatchingPicker: (() => void) | undefined;

    return component<unknown, { footer: HTMLElement }>()({
        emojiPickerMounted: false,
        /** What the panel shows: a spinner while loading, the emoji once ready, or a retry. */
        emojiPickerState: '' as '' | 'loading' | 'ready' | 'failed',
        /**
         * Connecting the custom element starts its data request, so it is mounted on
         * first use and then kept, with its tab and search.
         */
        prepareEmojiPicker() {
            if (disposed || this.emojiPickerState === 'loading' || this.emojiPickerState === 'ready') return;
            const mount = () => {
                if (!disposed) this.emojiPickerMounted = true;
            };
            const load = () => {
                if (emojiPickerReady()) return mount();
                void loadEmojiPicker().then(mount, () => {
                    if (!disposed) this.emojiPickerState = 'failed';
                });
            };
            const failed = this.emojiPickerState === 'failed';
            this.emojiPickerState = 'loading';
            if (!failed || !this.emojiPickerMounted) return load();
            // An element that could not read its data never tries again: take a new one.
            stopWatchingPicker?.();
            this.emojiPickerMounted = false;
            void this.$nextTick(load);
        },
        configureEmojiPicker(picker: Picker, labels?: Picker['i18n']) {
            // Read the common labels only when a picker actually mounts. The
            // floating picker retains its Alpine scope after moving to body.
            const shared = this.footer?.dataset.wcEmojiLabels;
            if (labels) picker.i18n = labels;
            else if (shared) picker.i18n = JSON.parse(shared);
            stopWatchingPicker?.();
            stopWatchingPicker = watchEmojiPicker(picker, shown => { this.emojiPickerState = shown ? 'ready' : 'failed'; });
        },
        disposeEmojiPicker() {
            disposed = true;
            stopWatchingPicker?.();
        },
    });
}
