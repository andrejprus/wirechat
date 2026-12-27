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

function apply() {
    const root = document.documentElement;
    if (!root.hasAttribute('data-wirechat-appearance')) return;
    root.style.setProperty('--wc-chat-text-size', current.size / 16 + 'rem');
    root.dataset.wcChatBackground = current.background;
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
        setSize(size: number) {
            save(preferences(size, current.background));
        },
        setBackground(background: string) {
            save(preferences(current.size, background));
        },
        reset() {
            if (!this.isDefault) save(defaults);
        },
    });
}

register({ wirechatChatAppearance });

if (typeof document !== 'undefined' && document.documentElement.hasAttribute('data-wirechat-appearance')) {
    load();
    document.addEventListener('livewire:navigated', apply);
    window.addEventListener('storage', event => {
        if (event.key === key || event.key === null) load();
    });
    window.addEventListener('pageshow', event => {
        if (event.persisted && !temporary) load();
    });
}
