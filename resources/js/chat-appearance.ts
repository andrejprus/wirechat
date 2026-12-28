import { component, register } from './wirechat/alpine';

const key = 'wirechat.chatAppearance';
const backgrounds = [
    'default', 'mint', 'sky', 'dusk', 'peach', 'aurora', 'sunrise', 'lagoon',
    'orchid', 'meadow', 'ember', 'glacier', 'sorbet', 'horizon', 'midnight', 'dots',
    'grid', 'waves', 'hexagons', 'triangles', 'chevrons', 'rings', 'diamonds', 'stripes',
    'scales', 'bricks', 'crosses', 'linen', 'sage', 'mist', 'blush', 'stars', 'arches', 'confetti', 'berry',
] as const;
type Background = typeof backgrounds[number];
type Preferences = { size: number; background: Background };
const defaults: Preferences = { size: 16, background: 'default' };

function preferences(size: unknown, background: unknown): Preferences {
    return {
        size: typeof size === 'number' && Number.isInteger(size) && size >= 12 && size <= 20 ? size : defaults.size,
        background: backgrounds.find(value => value === background) ?? defaults.background,
    };
}

function read(raw: string | null): Preferences {
    try {
        const data = raw && JSON.parse(raw);
        return preferences(data?.size, data?.background);
    } catch {
        return defaults;
    }
}

// One preference per browser origin. Each open settings window keeps its own Alpine bindings.
let current = defaults;
let temporary = false;

/** A page of the chat itself opts in. On a host's own page only its widgets take the preference. */
function targets(): HTMLElement[] {
    const root = document.documentElement;
    if (root.hasAttribute('data-wirechat-appearance')) return [root];

    return Array.from(document.querySelectorAll?.<HTMLElement>('[data-wc-widget]') ?? []);
}

function paint(elements = targets()) {
    for (const element of elements) {
        element.style.setProperty('--wc-chat-text-size', current.size / 16 + 'rem');
        element.dataset.wcChatBackground = current.background;
    }
}

function apply() {
    const elements = targets();
    if (!elements.length) return;
    paint(elements);
    window.dispatchEvent(new Event('wc-chat-appearance-changed'));
}

function save(next: Preferences) {
    current = next;
    try {
        if (next === defaults) localStorage.removeItem(key);
        else localStorage.setItem(key, JSON.stringify(next));
        temporary = false;
    } catch {
        temporary = true;
    }
    apply();
}

function load() {
    try {
        current = read(localStorage.getItem(key));
        temporary = false;
    } catch {
        temporary = true;
    }
    apply();
}

function wirechatChatAppearance(labels: Partial<Record<Background, string>>) {
    return component()({
        ...current,
        temporary,
        get backgroundLabel(): string {
            return labels[this.background] ?? '';
        },
        get isDefault(): boolean {
            return this.size === defaults.size && this.background === defaults.background;
        },
        sync() {
            this.size = current.size;
            this.background = current.background;
            this.temporary = temporary;
        },
        announceSaved() {
            // What this browser refuses to keep is said on the page instead.
            if (!temporary) this.$dispatch('wirechat-toast', { type: 'success', message: this.$root.dataset.saved });
        },
        setSize(size: number) {
            save(preferences(size, current.background));
        },
        setBackground(background: string) {
            save(preferences(current.size, background));
            this.announceSaved();
        },
        reset() {
            if (this.isDefault) return;
            save(defaults);
            this.announceSaved();
        },
    });
}

register({ wirechatChatAppearance });

if (typeof document !== 'undefined' && targets().length) {
    load();
    document.addEventListener('livewire:navigated', apply);
    // A morph of a widget drops the attributes the server did not send.
    document.addEventListener('livewire:init', () => {
        (window as unknown as { Livewire?: { hook(name: string, run: () => void): void } }).Livewire
            ?.hook('morphed', () => paint());
    });
    window.addEventListener('storage', event => {
        if (event.key === key || event.key === null) load();
    });
    window.addEventListener('pageshow', event => {
        if (event.persisted && !temporary) load();
    });
}
