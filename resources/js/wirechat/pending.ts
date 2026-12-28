// Skeletons for waits that no component can show itself: a dialog, a chat or a page
// that is not there yet. Only the events that open something count, so polls, live
// updates and saves never bring one up.

interface Message {
    component: { el: HTMLElement };
    actions: Iterable<{ name: string; params?: unknown[] }>;
}

type Interceptor = (hooks: {
    message: Message;
    onSend(handler: () => void): void;
    onFinish(handler: () => void): void;
}) => void;

/** The event that opens something, and the cover that stands in for it. */
const OPENS: Record<string, string> = {
    openWirechatModal: 'dialog',
    openChatDrawer: 'dialog',
    openChatListDrawer: 'dialog',
    'open-chat': 'chat',
    openChatWidget: 'chat',
    'admin-peek': 'peek',
};

/** A page that never arrives must not stay covered. */
const PATIENCE = 20000;

/** Information has a picture above its rows, a form of settings has blocks, the rest is a list. */
function shapeOf(component: string) {
    if (/info$/.test(component)) return 'info';
    return /settings|status|password|rules|age-limit|countries|permissions|links\.(create|show)|report/.test(component) ? 'settings' : 'panel';
}

function watchDialogs() {
    const livewire = window.Livewire as unknown as { interceptMessage?(callback: Interceptor): void };
    livewire.interceptMessage?.(({ message, onSend, onFinish }) => {
        const covers: HTMLElement[] = [];
        onSend(() => {
            for (const { name, params } of message.actions) {
                const kind = name === '__dispatch' ? OPENS[String(params?.[0])] : undefined;
                if (!kind) continue;
                const cover = message.component.el.querySelector<HTMLElement>(`[data-wc-pending="${kind}"]`);
                if (!cover) continue;
                // Information about a person or group has a picture above its rows.
                const target = (params?.[1] as { component?: unknown } | undefined)?.component;
                cover.dataset.shape = shapeOf(String(target));
                cover.hidden = false;
                covers.push(cover);
            }
        });
        // The answer is applied in the same task: wait one frame for the content.
        onFinish(() => requestAnimationFrame(() => covers.forEach(cover => { cover.hidden = true; })));
    });
}

function watchNavigation() {
    let timer: number | undefined;
    const uncover = () => {
        clearTimeout(timer);
        document.querySelectorAll('[data-wc-page-cover]').forEach(cover => cover.remove());
    };
    const onShow = (element: Element | null) => element?.getClientRects().length ? element : null;

    document.addEventListener('livewire:navigate', event => {
        const { url, history } = (event as CustomEvent<{ url: URL; history: boolean }>).detail;
        // Back and forward come from the cache.
        if (history) return;
        // Another listener may still take the visit over.
        void Promise.resolve().then(() => {
            if (event.defaultPrevented) return;
            uncover();
            const chat = Array.from(document.querySelectorAll<HTMLAnchorElement>('a[data-wc-chat][href]'))
                .some(link => link.href === url.href);
            const template = document.querySelector<HTMLTemplateElement>(`template[data-wc-cover="${chat ? 'chat' : 'page'}"]`);
            const region = onShow(document.querySelector(chat ? '[data-wc-main]' : '[data-wc-content]'))
                ?? document.querySelector('[data-wc-page]');
            if (!template || !region) return;
            region.append(template.content.cloneNode(true));
            timer = window.setTimeout(uncover, PATIENCE);
        });
    });
    // Before Livewire keeps the outgoing page for the way back.
    document.addEventListener('livewire:navigating', uncover);
    document.addEventListener('livewire:navigated', uncover);
    window.addEventListener('pageshow', uncover);
}

/** A button whose request is still running takes no second press, from the keyboard either. */
function ignoreRepeats() {
    document.addEventListener('click', event => {
        if (!(event.target as Element | null)?.closest?.('button[data-loading], button[aria-busy="true"]')) return;
        event.preventDefault();
        event.stopImmediatePropagation();
    }, true);
}

export function showPendingSkeletons() {
    if (typeof document === 'undefined' || typeof document.addEventListener !== 'function'
        || typeof document.querySelectorAll !== 'function' || typeof window.addEventListener !== 'function') return;
    watchNavigation();
    ignoreRepeats();
    if (window.Livewire) watchDialogs();
    else document.addEventListener('livewire:init', watchDialogs, { once: true });
}
