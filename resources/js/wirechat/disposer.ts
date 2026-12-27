import type { Stop } from './alpine';

/**
 * Everything a component has to undo when it leaves the page: listeners,
 * observers, subscriptions. Disposing runs each once, in the order registered,
 * and leaves the disposer ready to be filled again.
 */
export function disposer() {
    const stops: Stop[] = [];

    return {
        get size() {
            return stops.length;
        },
        add(stop: Stop | undefined) {
            if (stop) stops.push(stop);
        },
        /** Adds a listener that goes again with the rest. */
        on<E extends Event = Event>(target: EventTarget, type: string, listener: (event: E) => void, options?: AddEventListenerOptions) {
            target.addEventListener(type, listener as EventListener, options);
            stops.push(() => target.removeEventListener(type, listener as EventListener, options));
        },
        dispose() {
            for (const stop of stops.splice(0)) stop();
        },
    };
}

export type Disposer = ReturnType<typeof disposer>;
