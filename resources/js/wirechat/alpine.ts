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

interface LivewireChild {
    $el: HTMLElement;
    panel?: string;
    $dispatchSelf(name: string, detail: object): void;
    interceptMessage(callback: (hooks: {
        onSuccess(handler: (response: { payload: { effects: { redirect?: string } } }) => void): void;
        onFinish(handler: Stop): void;
    }) => void): Stop;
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
            navigate(url: URL | string): void;
            interceptMessage(callback: (hooks: {
                onSuccess(handler: (response: { payload: { effects: { redirectUsingNavigate?: boolean } } }) => void): void;
            }) => void): Stop;
            interceptRequest?(callback: (hooks: {
                onRedirect(handler: (redirect: { url: string; preventDefault(): void }) => void): void;
            }) => void): Stop;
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
