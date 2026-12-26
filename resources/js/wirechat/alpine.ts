import type Echo from 'laravel-echo';

export type Id = string | number;
export type Stop = () => void;

type Provider = (...args: never[]) => object;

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
        Alpine?: { data(name: string, factory: Provider): void };
        Echo?: Echo<'reverb'>;
        Livewire: {
            find(id: string): LivewireChild | undefined;
            dispatch(name: string, detail?: object): void;
        };
    }
}

// Livewire loads @assets in the head on first render and on demand for late mounts.
export function register(providers: Record<string, Provider>) {
    const install = () => {
        for (const [name, provider] of Object.entries(providers)) window.Alpine?.data(name, provider);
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
