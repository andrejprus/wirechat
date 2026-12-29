import { deny } from '../../wirechat/access';
import { reportFailure } from '../../wirechat/failures';
import { purge } from './memory';

/** A refused request: its status, and the code and words that the server gave with it. */
export class UiError extends Error {
    constructor(
        readonly status: number,
        readonly code = '',
        readonly errors: Readonly<Record<string, readonly string[]>> = {},
        /** Translated by the server, and empty where the answer was not its own. */
        readonly text = '',
        readonly redirect = '',
        /** Seconds. */
        readonly retryAfter = 0,
    ) {
        super(`${status} ${code}`);
        this.name = 'UiError';
    }
}

/** Whose request it was. */
export interface Owner {
    /** Where the endpoints of the screen are, without a trailing slash. */
    base: string;
    panel: string;
    /** The account that the page was drawn for. */
    viewer: string;
    /** The screen's mount point, which places a notice in its widget. */
    element: Element;
}

/** Another page says why, and a page load goes there by itself. */
const PAGE_ANSWERS = ['warning_unread', 'two_factor', 'unverified', 'screen_off', 'maintenance'];

/** A screen shows these itself: it knows what the request was about. */
const SCREEN_ANSWERS = [403, 404, 409, 423];

/** How long a page counts as just loaded again: longer than any timer waits between two reads. */
const RELOAD_PAUSE = 600_000;

function toast(type: 'warning' | 'error', message: string) {
    window.dispatchEvent(new CustomEvent('wirechat-toast', { detail: { type, message } }));
}

/**
 * Loads the page again, once for each reason. Where the new page is refused in the same way,
 * loading it once more would go on for ever: then the words of the refusal are all that is left.
 * Every further refusal counts the pause anew, so that no timer loads the page again later.
 */
function loadAgain(reason: string, text: string) {
    const key = `wc-reload:${reason}:${window.location.pathname}`;
    let again = false;
    try {
        again = Date.now() - Number(window.sessionStorage.getItem(key)) < RELOAD_PAUSE;
        window.sessionStorage.setItem(key, String(Date.now()));
    } catch {
        // Storage can be refused; the page is loaded again all the same.
    }
    if (!again) window.location.reload();
    else if (text) toast('error', text);
}

/** Does what every screen does alike. The caller gets the error afterwards. */
export function settle(owner: Owner, error: UiError, background: boolean) {
    // A read that nobody waits for stays without words here too.
    const reload = () => loadAgain(error.code || String(error.status), background ? '' : error.text);
    const notice = (status: number) => reportFailure(status, { el: owner.element });

    if (error.status === 401) {
        purge();
        deny(owner.panel, owner.viewer, true);
        if (!notice(401)) reload();
    } else if (error.code === 'panel_denied') {
        purge();
        deny(owner.panel, owner.viewer);
    } else if (error.code === 'viewer_changed') {
        purge();
        // What the page shows goes at once, as with a peer's news: it may not be loaded again.
        deny(owner.panel, owner.viewer, true);
        reload();
    } else if (PAGE_ANSWERS.includes(error.code) || error.status === 426) {
        if (error.redirect) window.location.assign(error.redirect);
        else reload();
    } else if (error.status === 419) {
        // A write of a page whose sign-in was replaced is refused here, before the account is compared.
        purge();
        if (!notice(419)) reload();
    } else if (!background && !SCREEN_ANSWERS.includes(error.status)
        && !(error.status === 422 && Object.keys(error.errors).length)) {
        const busy = error.status === 429 || error.status === 503;
        if (error.text) {
            toast(busy ? 'warning' : 'error', error.text);
        } else {
            // The notice has one sentence for a busy server.
            notice(busy ? 429 : error.status);
        }
    }
}
