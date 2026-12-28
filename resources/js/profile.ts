import { showLanguage } from './language-picker';
import { appPicker } from './picker';
import { appRows } from './profile-rows';
import { component, register } from './wirechat/alpine';
import { containingWidget, focusInPlace } from './wirechat/dom';
import { getJson } from './wirechat/request';
import { escapeSelect } from './wirechat/settings';

interface Profile {
    name: string;
    save(photo: string | null): Promise<void>;
    details: Record<string, string | null>;
}

interface PhotoRefs {
    photoFile: HTMLInputElement;
    crop: HTMLCanvasElement;
}

const directions: Record<string, [number, number]> = {
    ArrowLeft: [-1, 0],
    ArrowRight: [1, 0],
    ArrowUp: [0, -1],
    ArrowDown: [0, 1],
};

/** Where the editor is opened from, the nearest first: its pencil, else the account menu. */
const openers = ['[data-wc-opens="app.settings.profile"]', '[dusk="signed-in-account-menu"]', '[dusk="return_to_home_button_dispatch"]', '#chatReturn'];

const onShow = (element: Element) => element.getClientRects().length > 0
    && element.checkVisibility?.({ visibilityProperty: true, checkVisibilityCSS: true }) !== false;

/**
 * A save closes the editor. Its window returns focus to what opened it, which
 * can be gone by then, such as an item of a closed menu. Focus that was left
 * nowhere goes to a control that leads back. Runs after the editor is destroyed.
 */
function keepFocus(editor: HTMLElement, host: ParentNode) {
    // Longer than the fade of the closing window.
    window.setTimeout(() => {
        const active = document.activeElement;
        if ((editor.isConnected && onShow(editor)) || (active && active !== document.body && onShow(active))) return;
        for (const selector of openers) {
            const target = [...host.querySelectorAll<HTMLElement>(selector)].find(onShow);
            if (target) return focusInPlace(target);
        }
    }, 400);
}

function WirechatProfileEditor() {
    let image: HTMLImageElement | null = null;
    let pointer: { id: number; x: number; y: number } | null = null;
    let lookups = 0;
    let lookup: Promise<void> | null = null;
    // The fields as they were loaded.
    let loaded = '';
    let warn: ((event: BeforeUnloadEvent) => void) | null = null;

    return component<Profile, { $refs: PhotoRefs }>()({
        editing: false,
        removing: false,
        busy: false,
        saving: false,
        invalid: false,
        escapeSelect,
        showLanguage,
        zoom: 1,
        x: 0,
        y: 0,

        init() {
            loaded = JSON.stringify([this.$wire.name, this.$wire.details]);
            // A full page load, such as another language or signing out, asks first.
            warn = (event: BeforeUnloadEvent) => {
                if (this.$root.isConnected && this.dirty) event.preventDefault();
            };
            window.addEventListener('beforeunload', warn);
        },
        destroy() {
            if (warn) window.removeEventListener('beforeunload', warn);
        },
        get dirty(): boolean {
            return this.editing || this.removing || JSON.stringify([this.$wire.name, this.$wire.details]) !== loaded;
        },

        /** Back to the values the form was opened with. */
        discard() {
            const [name, details] = JSON.parse(loaded) as [string, Record<string, string | null>];
            // A time zone still on its way belongs to the discarded place.
            lookups++;
            this.$wire.name = name;
            this.$wire.details = details;
            // A list may hold an entry that was added and not yet written.
            for (const list of this.$root.querySelectorAll('[x-data="appRows"]')) list.dispatchEvent(new CustomEvent('discarded'));
            this.resetPhoto();
        },

        revealError(element: HTMLElement) {
            this.$nextTick(() => {
                if (element.isConnected) element.scrollIntoView({ block: 'nearest' });
            });
        },

        async choose(file?: File) {
            if (!file || this.busy || this.saving) return;
            this.$refs.photoFile.value = '';
            this.invalid = false;
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 8 * 1024 * 1024) {
                this.invalid = true;
                return;
            }

            this.busy = true;
            const url = URL.createObjectURL(file);
            try {
                const next = new Image();
                next.src = url;
                await next.decode();
                if (!this.$root.isConnected) return;
                if (!next.naturalWidth || !next.naturalHeight || next.naturalWidth * next.naturalHeight > 40000000) {
                    this.invalid = true;
                    return;
                }
                image = next;
                this.editing = true;
                this.removing = false;
                this.zoom = 1;
                this.x = this.y = 0;
                this.draw();
                this.$nextTick(() => this.$refs.crop?.focus());
            } catch {
                this.invalid = true;
            } finally {
                URL.revokeObjectURL(url);
                this.busy = false;
                if (this.invalid) this.$nextTick(() => this.$refs.choose?.focus());
            }
        },

        draw(dx = 0, dy = 0) {
            if (!image) return;
            const canvas = this.$refs.crop;
            const size = canvas.width;
            const scale = size * this.zoom / Math.min(image.naturalWidth, image.naturalHeight);
            const width = image.naturalWidth * scale;
            const height = image.naturalHeight * scale;
            const clamp = (value: number, limit: number) => Math.min(limit, Math.max(-limit, value));

            // Offsets are measured in output pixels. No zoom or pan may uncover a border.
            this.x = clamp(this.x + dx, (width - size) / 2);
            this.y = clamp(this.y + dy, (height - size) / 2);
            const context = canvas.getContext('2d');
            if (!context) throw new Error('Canvas unavailable');
            context.fillStyle = '#ffffff';
            context.fillRect(0, 0, size, size);
            // Exclude the corners that the circular preview hides from the user.
            context.save();
            context.beginPath();
            context.arc(size / 2, size / 2, size / 2, 0, Math.PI * 2);
            context.clip();
            context.imageSmoothingQuality = 'high';
            context.drawImage(image, (size - width) / 2 + this.x, (size - height) / 2 + this.y, width, height);
            context.restore();
        },

        magnify(value: number) {
            const ratio = value / this.zoom;
            this.zoom = value;
            this.x *= ratio;
            this.y *= ratio;
            this.draw();
        },

        startPan(event: PointerEvent) {
            if (!event.isPrimary || event.button !== 0 || this.saving) return;
            this.$refs.crop.setPointerCapture(event.pointerId);
            pointer = { id: event.pointerId, x: event.clientX, y: event.clientY };
        },

        pan(event: PointerEvent) {
            if (pointer?.id !== event.pointerId) return;
            const scale = this.$refs.crop.width / this.$refs.crop.clientWidth;
            this.draw((event.clientX - pointer.x) * scale, (event.clientY - pointer.y) * scale);
            pointer.x = event.clientX;
            pointer.y = event.clientY;
        },

        nudge(event: KeyboardEvent) {
            const move = directions[event.key];
            if (!move || this.saving) return;
            event.preventDefault();
            const step = event.shiftKey ? 32 : 8;
            this.draw(move[0] * step, move[1] * step);
        },

        endPan() {
            pointer = null;
        },

        resetPhoto(remove = false) {
            image = pointer = null;
            this.editing = this.invalid = false;
            this.removing = remove;
            this.$nextTick(() => (remove ? this.$refs.undo : this.$refs.choose ?? this.$refs.remove)?.focus());
        },

        /** The time zone follows a country or city that the reader chose. */
        followPlace() {
            const run = ++lookups;
            const chosen = this.$wire.details.timezone;
            const url = new URL(this.$root.dataset.zoneUrl!, window.location.href);
            url.searchParams.set('country', this.$wire.details.country_code ?? '');
            url.searchParams.set('city', this.$wire.details.city ?? '');

            lookup = getJson<{ value: string; label: string }>(url, AbortSignal.timeout(5000)).then((zone) => {
                // A newer place, or a time zone chosen meanwhile, wins.
                if (run !== lookups || !zone.value || this.$wire.details.timezone !== chosen) return;
                this.$root.querySelector('[data-wc-field="timezone"] [x-data]')
                    ?.dispatchEvent(new CustomEvent('zone-found', { detail: zone }));
            }).catch(() => {
                // The time zone stays as it is and can be chosen by hand.
            });
        },

        async saveProfile() {
            if (this.busy || this.saving || this.invalid) return;
            this.saving = true;
            const editor = this.$root;
            const host = containingWidget(editor) ?? document;
            try {
                await lookup;
                const photo = this.editing ? this.$refs.crop.toDataURL('image/jpeg', 0.92)
                    : (this.removing ? 'remove' : null);
                await this.$wire.save(photo);
            } finally {
                this.saving = false;
            }
            keepFocus(editor, host);

            // Firefox can leave focus on the submit button when it is disabled.
            // Wait for Livewire to render the error before focusing the field.
            this.$nextTick(() => {
                // Livewire leaves the pickers as they are, so their state is set here.
                for (const input of this.$root.querySelectorAll('[data-wc-field] [role="combobox"]')) {
                    if (input.closest('[data-invalid]')) input.setAttribute('aria-invalid', 'true');
                    else input.removeAttribute('aria-invalid');
                }
                this.$root.querySelector<HTMLElement>('[aria-invalid="true"]')?.focus();
            });
        },
    });
}

register({ WirechatProfileEditor, appPicker, appRows });
