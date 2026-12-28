import { localScript } from './local-script';
import type { SecretScript } from './secret-entry';

declare const __WIRECHAT_SECRET_VERSION__: string;

const load = localScript(() => 'secret/chat.min.js?v=' + __WIRECHAT_SECRET_VERSION__, (script: SecretScript) => script.provider);

/** Only the dedicated page needs the secret chat controller. */
export function wirechatSecretChat() {
    let active: ReturnType<Awaited<ReturnType<typeof load>>> | undefined;
    let disposed = false;
    return {
        async init(this: { $el: HTMLElement }) {
            const root = this.$el;
            try {
                const create = await load();
                if (disposed || !root.isConnected) return;
                active = create();
                active.init.call(this);
            } catch {
                const error = root.querySelector<HTMLElement>('[data-secret="failed"]');
                if (error && !disposed) error.hidden = false;
            }
        },
        destroy() {
            disposed = true;
            active?.destroy();
        },
    };
}
