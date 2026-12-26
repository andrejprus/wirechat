{{-- Apply the preference before the first paint. Embedded widgets inherit the host theme. --}}
<script>
    (() => {
        if (window.WirechatAppearance) return;

        const key = 'wirechat.appearance';
        const system = window.matchMedia('(prefers-color-scheme: dark)');
        const valid = value => ['light', 'dark'].includes(value) ? value : 'system';
        let mode = 'system';

        try { mode = valid(localStorage.getItem(key)); } catch {}
        const apply = () => {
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
            }
        };

        apply();
        system.addEventListener('change', apply);
        document.addEventListener('livewire:navigated', apply);
        window.addEventListener('storage', event => {
            if (event.key !== key && event.key !== null) return;
            mode = valid(event.newValue);
            apply();
        });
    })();
</script>
