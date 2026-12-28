// The emoji picker is a second script of the package, fetched when a picker is first wanted.
declare const __WIRECHAT_PICKER_VERSION__: string;

// Read while the runtime runs: the picker script lies beside it, wherever the host serves assets from.
const runtime = typeof document === 'undefined' ? null : document.currentScript as HTMLScriptElement | null;

let pending: Promise<void> | undefined;

/** A host may register its own picker, which then takes precedence. */
export const emojiPickerReady = () => !!customElements.get('emoji-picker');

/** One request for all composers. A failed one is forgotten, so that the next call tries again. */
export function loadEmojiPicker(): Promise<void> {
    if (emojiPickerReady()) return Promise.resolve();
    return pending ??= new Promise<void>((resolve, reject) => {
        const script = document.createElement('script');
        const file = 'emoji/picker.min.js?v=' + __WIRECHAT_PICKER_VERSION__;
        script.src = runtime?.src ? new URL(file, runtime.src).href : '/vendor/wirechat/' + file;
        if (runtime?.nonce) script.nonce = runtime.nonce;
        const settle = () => {
            script.remove();
            pending = undefined;
            // An error page answered with status 200 loads too, so look for the element.
            if (emojiPickerReady()) resolve();
            else reject(new Error('The emoji picker could not be loaded'));
        };
        script.addEventListener('load', settle, { once: true });
        script.addEventListener('error', settle, { once: true });
        document.head.append(script);
    });
}
