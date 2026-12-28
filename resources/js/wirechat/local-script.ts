// Resolve beside the running bundle even when a host serves assets from a
// subdirectory. currentScript is no longer available at the time of the click.
const runtime = typeof document === 'undefined' ? null : document.currentScript as HTMLScriptElement | null;

/** Share one successful load per feature. A failed or stalled request can be retried. */
export function localScript<T>(path: () => string, read: (script: HTMLScriptElement) => T | undefined) {
    let pending: Promise<T> | undefined;

    return () => pending ??= new Promise<T>((resolve, reject) => {
        const file = path();
        const script = document.createElement('script');
        if (runtime?.src) {
            const url = new URL(file, runtime.src);
            // The same release as the running bundle, past any cache.
            url.search = new URL(runtime.src).search;
            script.src = url.href;
        } else {
            script.src = '/vendor/wirechat/' + file;
        }
        if (runtime?.nonce) script.nonce = runtime.nonce;

        const finish = (value?: T) => {
            clearTimeout(timer);
            script.onload = script.onerror = null;
            script.remove();
            if (value !== undefined) resolve(value);
            else reject(new Error('Could not load ' + file));
        };
        const timer = setTimeout(() => finish(), 20000);
        // A server can also return an error page with HTTP status 200.
        script.onload = () => finish(read(script));
        script.onerror = () => finish();
        document.head.append(script);
    }).catch(error => {
        // Also allow a retry if creating or attaching the script threw.
        pending = undefined;
        throw error;
    });
}
