// The server owns authentication, CSRF, translations and redirects. A failed
// sign-in should leave the same form, selection and keyboard on the phone.
((connectionError, sessionExpired, serverError) => {
    if (window !== window.top || location.pathname !== '/login') return;

    const install = () => {
        const main = document.querySelector('main[data-app-auth]');
        const form = main?.querySelector('form[method="POST" i]');
        if (!form || form.dataset.wirechatAndroid || form.action !== location.origin + '/login') return;
        const email = form.querySelector('input[name=email]');
        const password = form.querySelector('input[name=password]');
        const submit = form.querySelector('button[type=submit]');
        const token = form.querySelector('input[name=_token]');
        if (!email || !password || !submit || !token) return;
        form.dataset.wirechatAndroid = 'true';

        // A personal phone stays signed in, so messages keep arriving after a day offline.
        const remember = form.querySelector('input[name=remember]');
        if (remember) remember.checked = true;

        // WebView resizes for the IME. Keep the form anchored at its original
        // height instead of re-centering it every time a key panel changes.
        let width, height;
        const keepPosition = () => {
            if (innerWidth !== width) {
                width = innerWidth;
                height = 0;
            }
            height = Math.max(height, innerHeight);
            main.style.minHeight = height + 'px';
        };
        keepPosition();
        window.addEventListener('resize', keepPosition);

        const error = document.createElement('p');
        error.id = 'wirechat-login-error';
        error.className = 'text-sm text-red-600 dark:text-red-400';
        error.setAttribute('role', 'alert');
        error.hidden = true;
        submit.before(error);

        const showError = message => {
            error.textContent = message;
            error.hidden = false;
            if (error.getBoundingClientRect().bottom > innerHeight) {
                error.scrollIntoView({ block: 'nearest' });
            }
        };
        form.addEventListener('input', () => {
            error.hidden = true;
            error.textContent = '';
        });

        const refreshToken = async () => {
            const response = await fetch('/login', { mode: 'same-origin', cache: 'no-store' });
            if (!response.ok || response.redirected) return;
            const html = new DOMParser().parseFromString(await response.text(), 'text/html');
            const fresh = html.querySelector('main[data-app-auth] input[name=_token]');
            if (fresh?.value) token.value = fresh.value;
        };

        form.addEventListener('submit', async event => {
            event.preventDefault();
            if (submit.disabled || form.action !== location.origin + '/login') return;
            submit.disabled = true;
            form.setAttribute('aria-busy', 'true');
            error.hidden = true;
            const abort = new AbortController();
            const timer = setTimeout(() => abort.abort(), 25000);
            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    mode: 'same-origin',
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json' },
                    body: new FormData(form),
                    signal: abort.signal,
                });
                const destination = new URL(response.url);
                if (response.redirected && destination.origin === location.origin && destination.pathname !== '/login') {
                    // Let the server decide whether the next screen is chat, verification or two-factor auth.
                    location.replace(destination.href);
                    return;
                }
                if (response.status === 422) {
                    const { errors } = await response.json();
                    const message = Object.values(errors || {}).flat().find(item => typeof item === 'string');
                    if (message) {
                        showError(message);
                        return;
                    }
                }
                if (response.status === 419) {
                    await refreshToken();
                    showError(sessionExpired);
                    return;
                }
                showError(response.status >= 500 ? serverError : connectionError);
            } catch {
                showError(connectionError);
            } finally {
                clearTimeout(timer);
                submit.disabled = false;
                form.removeAttribute('aria-busy');
            }
        });
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', install, { once: true });
    else install();
})
