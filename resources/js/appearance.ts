type Appearance = 'light' | 'dark' | 'system';

declare global {
    interface Window {
        WirechatAppearance?: { readonly mode: Appearance; setMode(value: string): void };
    }
}

export function installAppearance() {
    if (window.WirechatAppearance) return;

    const key = 'wirechat.appearance';
    const system = window.matchMedia('(prefers-color-scheme: dark)');
    const valid = (value: string | null): Appearance => value === 'light' || value === 'dark' ? value : 'system';
    let mode: Appearance = 'system';

    try { mode = valid(localStorage.getItem(key)); } catch {}
    // The saved chat background colours the whole page, so it is set before the first paint too.
    const applyBackground = () => {
        if (!document.documentElement.hasAttribute('data-wirechat-appearance')) return;
        try {
            const saved = JSON.parse(localStorage.getItem('wirechat.chatAppearance') ?? 'null')?.background;
            if (typeof saved === 'string' && /^[a-z]+$/.test(saved)) document.documentElement.dataset.wcChatBackground = saved;
        } catch {}
    };
    const apply = () => {
        applyBackground();
        const dark = mode === 'dark' || (mode === 'system' && system.matches);
        document.documentElement.classList.toggle('dark', dark);
        document.documentElement.style.colorScheme = dark ? 'dark' : 'light';
        window.dispatchEvent(new CustomEvent('wc-appearance-changed', { detail: mode }));
    };

    window.WirechatAppearance = {
        get mode() { return mode; },
        setMode(value) {
            mode = valid(value);
            try { localStorage.setItem(key, mode); } catch {}
            apply();
        },
    };

    apply();
    system.addEventListener('change', apply);
    document.addEventListener('livewire:navigated', apply);
    window.addEventListener('storage', event => {
        if (event.key !== key && event.key !== null) return;
        mode = valid(event.newValue);
        apply();
    });
}
