/*
 * A link to another site shows where it really leads before it opens. The panel
 * says so on the confirm dialog; without that mark links behave as usual.
 */

import { askConfirm, type Link } from './ask';
import { own } from './confirm';
import { unicodeHost } from './punycode';

/** Alphabets whose letters pass for one another. */
const alike = [/\p{Script=Latin}/u, /\p{Script=Cyrillic}/u, /\p{Script=Greek}/u, /\p{Script=Armenian}/u];

function read(address: string): Link | null {
    let url: URL;
    try {
        url = new URL(address);
    } catch {
        return null;
    }
    if (!['http:', 'https:'].includes(url.protocol) || url.origin === location.origin) return null;

    const host = url.hostname;
    const unicode = unicodeHost(host);
    return {
        url: url.href,
        host,
        unicode: unicode === host ? '' : unicode,
        insecure: url.protocol !== 'https:',
        userinfo: url.username !== '' || url.password !== '',
        ip: host.startsWith('[') || /^\d+(\.\d+){3}$/.test(host),
        idn: host.split('.').some(label => label.startsWith('xn--')),
        mixed: unicode.split('.').some(label => alike.filter(script => script.test(label)).length > 1),
    };
}

/** The link under an event, when it is one to warn about. */
function external(event: Event) {
    const anchor = event.target instanceof Element ? event.target.closest<HTMLAnchorElement>('a[href]') : null;
    // Downloads are files of the chat, which may be stored on another host.
    if (!anchor || anchor.hasAttribute('download') || anchor.closest('[data-wc-question]') || !anchor.closest(own)
        || !document.querySelector('[data-wc-link-warning]')) return null;
    const link = read(anchor.href);
    return link ? { anchor, link } : null;
}

/*
 * Clicks are read while they bubble, after a long press on a message had its
 * chance to swallow the click that ends it.
 */
function followed(event: MouseEvent) {
    // The middle button arrives as auxclick; the right one opens a menu and follows nothing.
    if (event.defaultPrevented || event.button > 1) return;
    const found = external(event);
    if (!found) return;
    event.preventDefault();
    // The second click of a double click would only ask again.
    if (event.detail > 1) return;
    void askConfirm({ message: '', owner: found.anchor, link: found.link });
}

/** The browser's own tooltip names the host, whatever the words of the link say. */
function title(event: Event) {
    const found = external(event);
    if (!found) return;
    const { unicode, host } = found.link;
    found.anchor.title = unicode ? `${unicode} (${host})` : host;
}

export function warnAboutExternalLinks() {
    if (typeof document === 'undefined' || typeof document.addEventListener !== 'function') return;
    document.addEventListener('click', followed);
    document.addEventListener('auxclick', followed);
    document.addEventListener('pointerover', title);
    document.addEventListener('focusin', title);
}
