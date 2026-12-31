import type { Id } from './alpine';

/** Announces an incoming message once per browser: a sound, and a system notification where allowed. */
export interface Alert {
    /** The same in every tab for the same message. */
    entry: string;
    /** This tab shows the chat to the reader, so no tab announces the message. */
    watching: boolean;
    sound: boolean;
    title: string;
    options: NotificationOptions & { data: ChatTarget; renotify?: boolean };
}

export interface ChatTarget {
    url: string;
    conversation: Id;
    panel: string;
    tab: string;
    /** The service worker's id of the window that announced the message. */
    client?: string;
}

const DATABASE = 'wirechat-alerts';
const STORE = 'announced';
let audio: AudioContext | undefined;
let listening = false;
let client: string | undefined;

const wait = (milliseconds: number) => new Promise<void>((resolve) => setTimeout(resolve, milliseconds));

/** Browsers play sound only after the page was touched: unlock it on the first interaction. */
export function prepareAlertSound() {
    if (listening) return;
    listening = true;

    const unlock = () => {
        try {
            audio ??= new AudioContext();
            if (audio.state !== 'running') void audio.resume().catch(() => {});
        } catch {
            // No Web Audio: the system notification keeps its own sound.
        }
    };
    for (const type of ['pointerdown', 'keydown', 'touchend']) {
        document.addEventListener(type, unlock, { capture: true, passive: true });
    }
}

/** False when the browser does not let this tab play. */
async function ready(): Promise<boolean> {
    try {
        audio ??= new AudioContext();
        // Without permission to play, resume() stays pending.
        if (audio.state !== 'running') await Promise.race([audio.resume(), wait(300)]);

        return audio.state === 'running';
    } catch {
        return false;
    }
}

/** Two short synthesized notes; false when the browser does not let this tab play. */
async function chime(): Promise<boolean> {
    if (!await ready() || !audio) return false;

    try {
        for (const [index, frequency] of [880, 1175].entries()) {
            const at = audio.currentTime + index * 0.12;
            const oscillator = audio.createOscillator();
            const gain = audio.createGain();
            oscillator.frequency.value = frequency;
            gain.gain.setValueAtTime(0.0001, at);
            gain.gain.exponentialRampToValueAtTime(0.15, at + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.0001, at + 0.22);
            oscillator.connect(gain).connect(audio.destination);
            oscillator.start(at);
            oscillator.stop(at + 0.25);
        }

        return true;
    } catch {
        return false;
    }
}

/** True for the first tab that asks. IndexedDB decides it atomically across tabs. */
export function claim(entry: string): Promise<boolean> {
    return new Promise((resolve) => {
        try {
            const request = indexedDB.open(DATABASE, 1);
            request.onupgradeneeded = () => request.result.createObjectStore(STORE);
            request.onerror = () => resolve(true);
            request.onsuccess = () => {
                const database = request.result;
                const transaction = database.transaction(STORE, 'readwrite');
                const store = transaction.objectStore(STORE);
                let first = true;
                store.add(Date.now(), entry).onerror = (event) => {
                    first = false;
                    event.preventDefault();
                };
                const count = store.count();
                count.onsuccess = () => {
                    if (count.result <= 200) return;
                    // Recent ids stay: a slower tab may not have asked yet.
                    store.openCursor().onsuccess = (event) => {
                        const cursor = (event.target as IDBRequest<IDBCursorWithValue | null>).result;
                        if (!cursor) return;
                        // Longer than a page is told of a message again (AudibleMessage::MINUTES).
                        if (cursor.value < Date.now() - 900_000) cursor.delete();
                        cursor.continue();
                    };
                };
                transaction.oncomplete = () => { database.close(); resolve(first); };
                transaction.onabort = () => { database.close(); resolve(true); };
            };
        } catch {
            resolve(true);
        }
    });
}

/** Whether the reader has this chat in front of them in this tab. */
export function watching(conversation: Id, url?: string): boolean {
    if (document.visibilityState !== 'visible' || !document.hasFocus()) return false;
    if (url === window.location.href) return true;

    return Array.from(document.querySelectorAll<HTMLElement>('[data-wc-chat-header="' + CSS.escape(String(conversation)) + '"]'))
        .some((header) => header.checkVisibility?.({ visibilityProperty: true }) ?? header.getClientRects().length > 0);
}

/** The worker answers a registration with the id it knows this window by. */
function identify({ data }: MessageEvent<{ type?: string; id?: string } | null>) {
    if (data?.type === 'WIRECHAT_CLIENT') client = data.id;
}

/** Lets a click on a notification find this tab. */
export function registerTab(tab: string) {
    navigator.serviceWorker?.addEventListener?.('message', identify);
    void navigator.serviceWorker?.ready
        ?.then((registration) => registration.active?.postMessage({ type: 'REGISTER_CHAT', tag: tab }));
}

let opener: ((url: string) => void) | undefined;

/** A screen that routes by itself takes the way to a chat over while it is drawn. Returns the way to hand it back. */
export function openChatsWith(open: (url: string) => void): () => void {
    opener = open;

    return () => {
        if (opener === open) opener = undefined;
    };
}

export function openChat({ url, conversation, panel }: Omit<ChatTarget, 'tab'> & { tab?: string }) {
    if (document.querySelector('[data-wc-widget]')) {
        window.Livewire?.dispatch('open-chat', { conversation, arguments: { panel } });
    } else if (new URL(url, window.location.href).pathname !== window.location.pathname) {
        if (opener) opener(url);
        else if (window.Livewire?.navigate) window.Livewire.navigate(url);
        else window.location.assign(url);
    }
}

/** The host's own pictures, named by meta tags. A sender's avatar comes before the icon. */
function hostPictures() {
    const pictures: { icon?: string; badge?: string } = {};

    for (const name of ['icon', 'badge'] as const) {
        const content = document.querySelector<HTMLMetaElement>('meta[name="wirechat-notification-' + name + '"]')?.content;
        if (content) pictures[name] = content;
    }

    return pictures;
}

async function show(title: string, alert: Alert['options']) {
    const options = { ...hostPictures(), ...alert };

    // Phones show notifications only through a service worker.
    const registration = await navigator.serviceWorker?.getRegistration?.().catch(() => undefined);

    if (registration?.active) {
        // A restarted worker has forgotten its tabs.
        registration.active.postMessage({ type: 'REGISTER_CHAT', tag: options.data.tab });
        // A worker stopped since then has no tabs, so the notification names this one.
        await registration.showNotification(title, { ...options, data: { ...options.data, client } });

        return;
    }

    const notification = new Notification(title, options);
    notification.onclick = () => {
        window.focus();
        openChat(options.data);
        notification.close();
    };
}

/**
 * The sound alone, for a message that no live event announced. A tab that may not
 * play claims nothing, so that one that may still does.
 */
export async function ring(entry: string) {
    if (!await ready()) return;
    if (window.indexedDB && !await claim(entry)) return;

    await chime();
}

export async function announce({ entry, watching, sound, title, options }: Alert) {
    // The Android app's web view: the app itself notifies.
    if (/; wv\)/.test(navigator.userAgent)) return;

    if (watching) {
        await claim(entry);

        return;
    }

    // Without IndexedDB tabs cannot be told apart and there is nothing to wait for.
    if (window.indexedDB) {
        // The tab being read claims first, then a tab that may play sound, then any other.
        await wait(audio?.state === 'running' ? 300 : 1200);
        if (!await claim(entry)) return;
    }

    const notify = window.Notification?.permission === 'granted';
    // A phone in the background pops a notification up only when the system sounds it.
    const system = notify && document.visibilityState === 'hidden' && window.matchMedia('(pointer: coarse)').matches;
    const played = sound && !system && await chime();
    if (!notify) return;

    try {
        // One sound: the system's only when the page played none. Silent excludes vibration.
        await show(title, { ...options, ...(!sound || played ? { silent: true } : { vibrate: [200, 100, 200] }) });
    } catch {
        console.warn('Wirechat notification unavailable');
    }
}
