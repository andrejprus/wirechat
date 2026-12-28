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
}

const DATABASE = 'wirechat-alerts';
const STORE = 'announced';
let audio: AudioContext | undefined;
let listening = false;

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

/** Two short synthesized notes; false when the browser does not let this tab play. */
async function chime(): Promise<boolean> {
    try {
        audio ??= new AudioContext();
        // Without permission to play, resume() stays pending.
        if (audio.state !== 'running') await Promise.race([audio.resume(), wait(300)]);
        if (audio.state !== 'running') return false;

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
function claim(entry: string): Promise<boolean> {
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
                    store.clear();
                    store.put(Date.now(), entry);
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
export function watching(conversation: Id, url: string): boolean {
    if (document.visibilityState !== 'visible' || !document.hasFocus()) return false;
    if (url === window.location.href) return true;

    return Array.from(document.querySelectorAll<HTMLElement>('[data-wc-chat-header="' + CSS.escape(String(conversation)) + '"]'))
        .some((header) => header.checkVisibility?.({ visibilityProperty: true }) ?? header.getClientRects().length > 0);
}

/** Lets a click on a notification find this tab. */
export function registerTab(tab: string) {
    void navigator.serviceWorker?.ready
        ?.then((registration) => registration.active?.postMessage({ type: 'REGISTER_CHAT', tag: tab }));
}

export function openChat({ url, conversation, panel }: ChatTarget) {
    if (document.querySelector('[data-wc-widget]')) {
        window.Livewire?.dispatch('open-chat', { conversation, arguments: { panel } });
    } else if (new URL(url, window.location.href).pathname !== window.location.pathname) {
        if (window.Livewire?.navigate) window.Livewire.navigate(url);
        else window.location.assign(url);
    }
}

async function show(title: string, options: Alert['options']) {
    // Phones show notifications only through a service worker.
    const registration = await navigator.serviceWorker?.getRegistration().catch(() => undefined);

    if (registration?.active) {
        // A restarted worker has forgotten its tabs.
        registration.active.postMessage({ type: 'REGISTER_CHAT', tag: options.data.tab });
        await registration.showNotification(title, options);

        return;
    }

    const notification = new Notification(title, options);
    notification.onclick = () => {
        window.focus();
        openChat(options.data);
        notification.close();
    };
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
