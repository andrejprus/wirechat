import { UI_REVISION } from '../revision';
import { apply, type Effects } from './effects';
import { settle, UiError, type Owner } from './errors';
import { queue } from './queue';

interface ReadOptions {
    signal?: AbortSignal;
    /** A read that nobody waits for: it fails without a notice, and is repeated when throttled. */
    background?: boolean;
}

interface Reply {
    data?: unknown;
    effects?: Effects;
    code?: string;
    message?: string;
    errors?: Record<string, string[]>;
}

type Method = 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE';

/** A page of the package carries it in its head, a host's page on Livewire's script. */
function csrfToken() {
    return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content
        ?? document.querySelector<HTMLScriptElement>('script[data-csrf]')?.dataset.csrf ?? '';
}

async function read(response: Response): Promise<Reply | null> {
    if (!response.headers.get('Content-Type')?.includes('application/json')) return null;
    try {
        return await response.json() as Reply;
    } catch {
        return null;
    }
}

function refusal(response: Response | undefined, reply: Reply | null) {
    if (!response) return new UiError(0);
    // A sign-in page, or anything else in place of an answer: the page is out of date.
    if (response.ok) return new UiError(419);
    const code = reply?.code ?? '';

    return new UiError(response.status, code, reply?.errors, code ? reply?.message : '',
        reply?.effects?.redirect ?? '', Number(response.headers.get('Retry-After')) || 0);
}

function pause(seconds: number, signal?: AbortSignal) {
    signal?.throwIfAborted();

    return new Promise<void>((resolve, reject) => {
        const stop = () => {
            clearTimeout(timer);
            reject(signal?.reason);
        };
        const timer = setTimeout(() => {
            signal?.removeEventListener('abort', stop);
            resolve();
        }, Math.max(1, seconds) * 1000);
        signal?.addEventListener('abort', stop, { once: true });
    });
}

async function request<Data>(owner: Owner, method: Method, path: string, body: object | undefined, options: ReadOptions): Promise<Data> {
    // Said to the server as well, which does not take such a read for the use of a session.
    const address = owner.base + path
        + (method === 'GET' && options.background ? `${path.includes('?') ? '&' : '?'}background=1` : '');

    for (let attempt = 1; ; attempt++) {
        const headers = new Headers({
            Accept: 'application/json',
            // Named as a script's request, so that it never becomes the session's previous page.
            'X-Requested-With': 'XMLHttpRequest',
            'X-Wirechat-Ui': String(UI_REVISION),
            'X-Wirechat-Viewer': owner.viewer,
            'X-CSRF-TOKEN': csrfToken(),
        });
        const socket = window.Echo?.socketId();
        if (socket) headers.set('X-Socket-ID', socket);
        if (body !== undefined) headers.set('Content-Type', 'application/json');

        let response: Response | undefined;
        try {
            response = await fetch(address, {
                method,
                headers,
                body: body === undefined ? null : JSON.stringify(body),
                credentials: 'same-origin',
                signal: options.signal ?? null,
            });
        } catch (error) {
            if ((error as Error).name === 'AbortError') throw error;
        }

        const reply = response ? await read(response) : null;
        // A screen that is gone hears nothing more, also when its answer had already begun.
        options.signal?.throwIfAborted();

        if (response?.ok && reply) {
            apply(reply.effects);

            return reply.data as Data;
        }

        const error = refusal(response, reply);
        if (error.status === 429 && method === 'GET' && options.background && attempt < 3) {
            await pause(error.retryAfter, options.signal);
            continue;
        }

        settle(owner, error, options.background ?? false);
        throw error;
    }
}

/** The requests of one screen. Its writes go one at a time. */
export function client(owner: Owner) {
    const write = queue();
    const send = <Data>(method: Method, path: string, body: object) => write(() => request<Data>(owner, method, path, body, {}));

    return {
        get: <Data>(path: string, options: ReadOptions = {}) => request<Data>(owner, 'GET', path, undefined, options),
        post: <Data>(path: string, body: object = {}) => send<Data>('POST', path, body),
        put: <Data>(path: string, body: object = {}) => send<Data>('PUT', path, body),
        patch: <Data>(path: string, body: object = {}) => send<Data>('PATCH', path, body),
        delete: <Data>(path: string, body: object = {}) => send<Data>('DELETE', path, body),
    };
}
