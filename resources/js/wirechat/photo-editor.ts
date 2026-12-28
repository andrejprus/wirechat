// Text, emoji and "@" tags on a picked photo. The picture is drawn anew here and takes the upload's place.
import { component } from './alpine';
import { uploadFiles, type Uploading } from './composer-uploads';
import type { Composer, Layer, Original } from './composer-wire';
import { closeOnBackdrop, dialogLayer } from './dialog-layer';
import { disposer } from './disposer';
import { emojiPicker } from './emoji';
import { loadPhotoTools } from './photo-loader';
import type { Drawing } from './photo-tools';

interface Config {
    canTag: boolean;
    stickers: string[];
    failed: string;
    tooLarge: string;
}

interface Tag {
    id: number;
    name: string;
}

interface Member extends Tag {
    username?: string | null;
}

type Editing = Uploading & { $wire: Composer; originals(): Map<string, Original> };

const colours = ['#ffffff', '#000000', '#ef4444', '#facc15', '#22c55e', '#3b82f6'];

export function taggedPeople(trigger: HTMLElement | null): Tag[] {
    try {
        return JSON.parse(trigger?.dataset.tags ?? '[]') as Tag[];
    } catch {
        return [];
    }
}

export function wirechatPhotoEditor(config: Config = { canTag: false, stickers: [], failed: '', tooLarge: '' }) {
    const layer = dialogLayer();
    const emojiLayer = dialogLayer();
    const stops = disposer();
    // Files stay out of the reactive data: a proxy would break the browser's own methods.
    let drawing: Drawing | undefined;
    let name = '';
    let opening = 0;
    let searching = 0;
    let held: Layer | undefined;
    let timer: ReturnType<typeof setTimeout> | undefined;
    let sizes: ResizeObserver | undefined;

    return component<Composer, Editing>()({
        ...emojiPicker(),
        canTag: config.canTag,
        stickers: config.stickers,
        colours,
        // Null while closed: an empty address fires an error event when a chat opens.
        src: null as string | null,
        drawable: false,
        width: 0,
        draft: '',
        layers: [] as Layer[],
        selectedId: null as number | null,
        tags: [] as Tag[],
        search: '',
        matches: [] as Member[],

        init() {
            const composer = this.$root.closest<HTMLElement>('[data-wc-composer]');
            if (!composer) return;
            stops.on(composer, 'click', (event: Event) => {
                const trigger = (event.target as Element).closest<HTMLElement>('[data-wc-edit-photo]');
                if (trigger) void this.open(trigger);
            });
        },
        destroy() {
            opening++;
            stops.dispose();
            this.disposeEmojiPicker();
            emojiLayer.release();
            layer.release();
            this.forget();
        },
        async open(trigger: HTMLElement) {
            if (this.transfer.field || this.sending) return;
            const current = ++opening;
            const upload = trigger.dataset.wcEditPhoto ?? '';
            const original = this.originals().get(upload);
            const tags = taggedPeople(trigger);
            const stale = () => current !== opening || !trigger.isConnected || this.transfer.field || this.sending;
            let photo: Drawing;
            try {
                const { openDrawing } = await loadPhotoTools();
                if (stale()) return;
                photo = await openDrawing(trigger, original);
            } catch {
                if (!stale()) this.$dispatch('wirechat-toast', { type: 'error', message: config.failed });
                return;
            }
            if (stale()) return;
            this.forget();
            drawing = photo;
            name = upload;
            this.drawable = drawing.drawable;
            this.layers = drawing.layers;
            this.tags = tags;
            this.src = URL.createObjectURL(drawing.file);
            layer.open(() => this.$refs.dialog as HTMLDialogElement, this.$root, () => this.close(), () => {
                if ('ResizeObserver' in window) {
                    sizes = new ResizeObserver(() => this.measure());
                    sizes.observe(this.$refs.photo!);
                }
            });
        },
        measure() {
            this.width = this.$refs.photo?.clientWidth ?? 0;
        },
        selected(id?: number) {
            const target = id ?? this.selectedId;
            return this.layers.find(item => item.id === target);
        },
        select(id: number) {
            this.selectedId = id;
        },
        add(text: string) {
            if (!drawing?.drawable || this.layers.length >= 30) return;
            const item = drawing.layer(text, this.layers.length);
            this.layers.push(item);
            this.selectedId = item.id;
        },
        addText() {
            const text = this.draft.trim();
            if (!text) return;
            this.add(text);
            this.draft = '';
        },
        showEmojis() {
            if (!this.drawable) return;
            emojiLayer.open(() => this.$refs.emojiDialog as HTMLDialogElement, this.$root, () => this.close(), () => {
                this.prepareEmojiPicker();
            });
        },
        insertEmoji(emoji?: string) {
            const picker = this.$refs.emojiDialog as HTMLDialogElement;
            if (!picker.open || !emoji) return;
            this.add(emoji);
            picker.close();
        },
        change(key: 'text' | 'size' | 'color', value: string | number) {
            const item = this.selected();
            if (item) Object.assign(item, { [key]: value });
        },
        remove(id: number | null) {
            if (held?.id === id) held = undefined;
            this.layers = this.layers.filter(item => item.id !== id);
            this.selectedId = null;
        },
        layerStyle(item: Layer) {
            return drawing?.style(item, this.width);
        },
        grab(event: PointerEvent, id: number) {
            held = this.selected(id);
            this.selectedId = id;
            (event.currentTarget as HTMLElement).setPointerCapture(event.pointerId);
        },
        drag(event: PointerEvent) {
            if (held) drawing?.move(held, event, this.$refs.photo);
        },
        drop() {
            held = undefined;
        },
        /** The keyboard way: arrows move, plus and minus resize, Delete removes. */
        nudge(event: KeyboardEvent, id: number) {
            const item = this.selected(id);
            if (item) drawing?.nudge(item, event, () => this.remove(id));
        },
        lookUp() {
            clearTimeout(timer);
            const current = ++searching;
            timer = setTimeout(() => void this.$wire.photoTagCandidates(this.search.replace(/^@/, '')).then(found => {
                if (current === searching) this.matches = found.filter(member => !this.tags.some(tag => tag.id === member.id));
            }, () => {
                if (current === searching) this.matches = [];
            }), 150);
        },
        tag(member: Member) {
            if (!this.tags.some(tag => tag.id === member.id)) this.tags.push({ id: member.id, name: member.username || member.name });
            this.search = '';
            this.matches = [];
        },
        tagFirst() {
            const [first] = this.matches;
            if (first) this.tag(first);
        },
        untag(id: number) {
            this.tags = this.tags.filter(tag => tag.id !== id);
        },
        async save() {
            if (!drawing || this.transfer.field || this.sending) return;
            const wire = this.$wire;
            const originals = this.originals();
            const transfer = this.transfer;
            const replaced = name;
            const source = drawing.file;
            const ids = this.tags.map(tag => tag.id);
            const layers = this.layers.filter(item => item.text.trim()).map(item => ({ ...item }));
            const changed = drawing.changed(layers);
            // The closed window forgets what it held, and nothing is sent meanwhile.
            this.close();
            if (!changed) return wire.applyPhotoEdit(replaced, null, ids);
            // The upload pipeline draws the layers while scaling the original.
            // Removing every layer goes through the normal unedited photo path.
            uploadFiles(this, 'media', [source], uploaded => {
                if (!uploaded) return;
                // Nothing is sent while both pictures are in the list.
                const attempt = transfer.attempt;
                transfer.field = 'media';
                void wire.applyPhotoEdit(replaced, uploaded, ids)
                    .then(() => originals.delete(replaced))
                    .finally(() => { if (transfer.attempt === attempt) transfer.field = null; });
            }, { layers, failed: config.failed, tooLarge: config.tooLarge });
        },
        forget() {
            clearTimeout(timer);
            searching++;
            sizes?.disconnect();
            sizes = undefined;
            if (this.src) URL.revokeObjectURL(this.src);
            drawing = undefined;
            held = undefined;
            this.src = null;
            this.drawable = false;
            this.draft = '';
            this.search = '';
            this.matches = [];
            this.layers = [];
            this.tags = [];
            this.selectedId = null;
        },
        close() {
            const picker = this.$refs.emojiDialog as HTMLDialogElement | undefined;
            if (picker?.open) picker.close();
            else (this.$refs.dialog as HTMLDialogElement | undefined)?.close();
        },
        closed() {
            emojiLayer.release();
            if ((this.$refs.dialog as HTMLDialogElement).open) return;
            layer.release();
            this.forget();
        },
        closeOnBackdrop,
    });
}
