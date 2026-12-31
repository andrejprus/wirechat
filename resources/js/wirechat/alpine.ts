import type Echo from 'laravel-echo';

export type Id = string | number;
export type Stop = () => void;

/**
 * Listen to an event of the component. Livewire removes the listener with the
 * component and may return nothing, so the caller gets a way to stop of its own.
 */
export function onWire<Detail>(
    wire: { $on(name: string, callback: (detail: Detail) => void): unknown },
    name: string,
    callback: (detail: Detail) => void,
): Stop {
    let listening = true;
    const stop = wire.$on(name, detail => { if (listening) callback(detail); });
    return () => {
        listening = false;
        if (typeof stop === 'function') stop();
    };
}

type Provider = (...args: never[]) => object;
type Magic = () => unknown;

export interface LivewireComponent {
    el: HTMLElement;
    name?: string;
    parent?: LivewireComponent;
}

/** What Livewire hands an interceptor of messages, as far as the package uses it. */
export interface MessageHooks {
    message: {
        component: LivewireComponent;
        actions: ReadonlySet<{ name: string; params: readonly unknown[] }>;
    };
    cancel(): void;
    onSend(handler: (request: { payload: { updates: Record<string, unknown> } }) => void): void;
    onCancel(handler: Stop): void;
    onFailure(handler: Stop): void;
    onError(handler: (error: { response: Response; preventDefault: Stop }) => void): void;
    onSuccess(handler: (response: {
        payload: {
            effects: {
                html?: string;
                islandFragments?: string[];
                redirect?: string;
                redirectUsingNavigate?: boolean;
                dispatches?: { name: string; params?: { type?: string }; component?: string }[];
            };
        };
        onSync(handler: Stop): void;
        onMorphed(handler: Stop): void;
    }) => void): void;
    onFinish(handler: Stop): void;
}

/** The same for one request, which may carry the messages of several components. */
export interface RequestHooks {
    request: { messages: Iterable<{ component: LivewireComponent }>; options: { headers: Record<string, string> } };
    onFailure(handler: Stop): void;
    onError(handler: (error: { response: { status: number }; preventDefault: Stop }) => void): void;
    onRedirect(handler: (redirect: { url: string; preventDefault: Stop }) => void): void;
}

/** The same for one action, before its message is built. */
export interface ActionHooks {
    action: { name: string; mergeMetadata?(data: object): void };
    onFinish(handler: Stop): void;
}

interface LivewireChild {
    $el: HTMLElement;
    panel?: string;
    $dispatchSelf(name: string, detail: object): void;
    dispatch(name: string, detail?: object): void;
    interceptMessage(callback: (hooks: MessageHooks) => void): Stop;
}

declare global {
    interface Window {
        Alpine?: {
            data(name: string, factory: Provider): void;
            magic(name: string, factory: Magic): void;
        };
        Echo?: Echo<'reverb'>;
        Livewire: {
            find(id: string): LivewireChild | undefined;
            dispatch(name: string, detail?: object): void;
            dispatchTo(component: string, name: string, detail?: object): void;
            navigate(url: URL | string): void;
            hook(name: 'morphed', callback: Stop): void;
            interceptMessage(callback: (hooks: MessageHooks) => void): Stop;
            interceptRequest?(callback: (hooks: RequestHooks) => void): Stop;
        };
    }
}

// Livewire loads @assets in the head on first render and on demand for late mounts.
export function register(providers: Record<string, Provider>, magics: Record<string, Magic> = {}) {
    const install = () => {
        for (const [name, magic] of Object.entries(magics)) window.Alpine?.magic(name, magic);
        for (const [name, provider] of Object.entries(providers)) {
            window.Alpine?.data(name, function (this: unknown, ...args: never[]) {
                // Alpine adds getters that capture the mounted element. A separate
                // dictionary keeps these descriptors off the provider's shared
                // object shape, which can retain closed widgets in Chromium.
                const scope = provider.apply(this, args);
                if (Object.getPrototypeOf(scope) === null) return scope;
                return Object.create(null, Object.getOwnPropertyDescriptors(scope));
            });
        }
    };
    if (window.Alpine) install();
    else document.addEventListener('alpine:init', install, { once: true });
}

interface Magics {
    $root: HTMLElement;
    $el: HTMLElement;
    $refs: Record<string, HTMLElement>;
    $id(name: string): string;
    $nextTick(callback: Stop): void;
    $dispatch(name: string, detail: object): void;
    $watch(path: string, callback: (id: string | null) => void): void;
}

// Give methods the actual Livewire and inherited Alpine scope without adding
// those properties to the reactive object or masking Alpine's magic getters.
export function component<Wire = unknown, Parent = unknown>() {
    return <Data extends object>(data: Data & ThisType<Data & Magics & { $wire: Wire } & Parent>) => data;
}

export type ChatEvent = CustomEvent<{
    arguments?: { widgetId?: string; panel?: string };
    panel?: string;
    conversation?: Id;
}>;
