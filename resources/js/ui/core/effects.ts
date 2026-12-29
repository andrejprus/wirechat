import { emit } from './bridge';

export interface Effects {
    /** As the detail of the "wirechat-toast" event. */
    toasts?: readonly object[];
    events?: readonly { name: string; detail?: object; to?: string }[];
    redirect?: string | null;
}

/** What an answer asks of the page: what dispatch() and redirect() did in a component. */
export function apply(effects: Effects | undefined) {
    for (const toast of effects?.toasts ?? []) window.dispatchEvent(new CustomEvent('wirechat-toast', { detail: toast }));
    for (const { name, detail, to } of effects?.events ?? []) emit(name, detail, to);
    if (effects?.redirect) window.location.assign(effects.redirect);
}
