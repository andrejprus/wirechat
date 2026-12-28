// Browser-only photo work. This bundle has no Alpine state or event listeners.
import { isPhoto, type Layer, type Original } from './composer-wire';
import { animated, photoFont, preparePhoto } from './compress';

const clamp = (value: number, low = 0, high = 1) => Math.min(high, Math.max(low, value));

/** One local edit. Work on a copy so that cancelling leaves the earlier layers intact. */
class Drawing {
    readonly layers: Layer[];
    #before: string;
    #next: number;

    constructor(readonly file: File, readonly drawable: boolean, saved: Layer[] = []) {
        this.layers = saved.map(item => ({ ...item }));
        this.#before = JSON.stringify(this.layers);
        this.#next = saved.reduce((highest, item) => Math.max(highest, item.id), 0);
    }

    changed(layers: Layer[]) {
        return this.drawable && JSON.stringify(layers) !== this.#before;
    }

    layer(text: string, count: number): Layer {
        // Stagger the initial positions so the last sticker stays visible.
        return { id: ++this.#next, text, x: 0.5, y: 0.3 + (count % 5) * 0.1, size: 0.1, color: '#ffffff' };
    }

    style(item: Layer, width: number) {
        const size = item.size * width;
        return {
            left: `${item.x * 100}%`,
            top: `${item.y * 100}%`,
            fontSize: `${size}px`,
            fontFamily: photoFont,
            fontWeight: '600',
            color: item.color,
            textShadow: `0 0 ${size * 0.12}px rgba(0, 0, 0, 0.6)`,
        };
    }

    move(item: Layer, event: PointerEvent, photo: HTMLElement | undefined) {
        const box = photo?.getBoundingClientRect();
        if (!box?.width || !box.height) return;
        item.x = clamp((event.clientX - box.left) / box.width);
        item.y = clamp((event.clientY - box.top) / box.height);
    }

    nudge(item: Layer, event: KeyboardEvent, remove: () => void) {
        const step = event.shiftKey ? 0.05 : 0.01;
        if (event.key === 'ArrowLeft') item.x = clamp(item.x - step);
        else if (event.key === 'ArrowRight') item.x = clamp(item.x + step);
        else if (event.key === 'ArrowUp') item.y = clamp(item.y - step);
        else if (event.key === 'ArrowDown') item.y = clamp(item.y + step);
        else if (event.key === '+' || event.key === '=') item.size = clamp(item.size + 0.01, 0.03, 0.4);
        else if (event.key === '-') item.size = clamp(item.size - 0.01, 0.03, 0.4);
        else if (event.key === 'Delete' || event.key === 'Backspace') remove();
        else return;
        event.preventDefault();
        event.stopPropagation();
    }
}

async function openDrawing(trigger: HTMLElement, original?: Original) {
    let file = original?.file;
    if (!file) {
        const response = await fetch(trigger.dataset.src ?? '', { credentials: 'same-origin' });
        if (!response.ok) throw new Error('unavailable');
        const blob = await response.blob();
        file = new File([blob], trigger.dataset.name ?? 'photo', { type: blob.type });
    }
    return new Drawing(file, isPhoto(file) && !await animated(file), original?.layers);
}

// Only the two stateless functions cross the script boundary. Every open gets a new drawing.
const tools = { openDrawing, preparePhoto };
export type { Drawing };
export type PhotoScript = HTMLScriptElement & { tools?: typeof tools };
const script = document.currentScript as PhotoScript | null;
if (script) script.tools = tools;
