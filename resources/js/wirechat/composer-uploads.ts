// Choosing, checking, compressing and ordering the files of the composer.
import { component, type Stop } from './alpine';
import { compressPhoto, isPhoto } from './compress';
import type { CompressionChoice } from './compress';
import type { Composer, Field, Original, Progress, Transfer, UploadOptions } from './composer-wire';
import { dragUpload, uploadNames } from './reorder';
import type { wirechatComposer } from './composer';

type ComposerState = ReturnType<typeof wirechatComposer>;

export interface Uploading {
    transfer: Transfer;
    uploadOptions: UploadOptions;
    sending: boolean;
    $wire: Composer;
    compression?: CompressionChoice;
    originals?(): Map<string, Original>;
    $dispatch(name: string, detail: object): void;
}

export const extensionOf = (file: File) => {
    const dot = file.name.lastIndexOf('.');
    return dot < 0 ? '' : file.name.slice(dot + 1).toLowerCase();
};

export const warn = (composer: Uploading, message: string) => composer.$dispatch('wirechat-toast', { type: 'warning', message });

/** How photos are sent with the current choice: their longest side, or as they are. */
export function sentAs(composer: Uploading) {
    const rules = composer.uploadOptions.compression;
    const choice = composer.compression;
    return rules && choice?.on ? String(choice.hd ? rules.hdSide : rules.side) : 'original';
}

/** The files of one field that pass its rules, within the remaining upload count. */
export function accepted(composer: Uploading, type: Field, files: File[], taken = 0) {
    const options = composer.uploadOptions;
    const rules = options[type];
    const remaining = options.maxUploads === null ? files.length
        : Math.max(0, options.maxUploads - composer.$wire.files.length - composer.$wire.media.length - taken);
    if (files.length > remaining) warn(composer, rules.tooMany);

    return files.slice(0, remaining).filter(file => {
        // A photo to be compressed is measured once it is.
        if (file.size > rules.maxBytes && !(type === 'media' && sentAs(composer) !== 'original' && isPhoto(file))) {
            warn(composer, rules.tooLarge);
            return false;
        }
        if (!rules.extensions.includes(extensionOf(file))) {
            warn(composer, rules.invalidType);
            return false;
        }
        return true;
    });
}

export function uploadFiles(composer: Uploading, type: Field, files: File[], after?: Stop, added?: string[]) {
    const { transfer, uploadOptions: options } = composer;
    const rules = options.compression;
    const sent = sentAs(composer);
    transfer.field = type;
    transfer.progress = 0;
    const attempt = transfer.attempt;
    const stopped = () => transfer.disposed || transfer.attempt !== attempt;
    const reset = () => {
        transfer.field = null;
        transfer.transmitting = false;
        transfer.progress = 0;
    };
    if (type !== 'media' || !rules || sent === 'original' || !files.some(isPhoto)) {
        return transmit(files);
    }

    // One at a time: decoding large photos together can exhaust a phone's memory.
    void (async () => {
        const ready: File[] = [];
        const picked: File[] = [];
        for (const file of files) {
            const smaller = await compressPhoto(file, Number(sent), rules.quality);
            if (stopped()) return;
            if (smaller.size > options.media.maxBytes) {
                warn(composer, options.media.tooLarge);
                continue;
            }
            ready.push(smaller);
            picked.push(file);
        }
        if (ready.length) transmit(ready, picked);
        else reset();
    })().catch(() => { if (!stopped()) failed(); });

    function failed() {
        reset();
        if (!transfer.disposed) composer.$dispatch('wirechat-toast', { type: 'error', message: options.failed });
    }

    function transmit(ready: File[], picked: File[] = files) {
        const keep = (index: number, result: unknown) => {
            const name = Array.isArray(result) ? result[index] : result;
            if (typeof name !== 'string') return;
            added?.push(name);
            const file = picked[index];
            if (type === 'media' && file && isPhoto(file)) composer.originals?.().set(name, { file, sent });
        };
        const finished = () => {
            reset();
            // Start after Livewire has drained its current upload callback.
            if (after) queueMicrotask(after);
        };
        // Allow for multipart headers. S3 and large payloads need individual requests.
        const bytes = ready.reduce((total, file) => total + file.size + 1024, 1024);
        const batch = ready.length > 1 && ready.length <= options.batchSize
            && (options.maxPostBytes <= 0 || bytes <= options.maxPostBytes);
        const progress = (index: number, count: number): Progress => event => {
            transfer.transmitting = event.detail.progress < 100;
            transfer.progress = Math.round((index * 100 + event.detail.progress) / count);
        };
        if (batch) {
            const all = (result?: unknown) => {
                ready.forEach((_, index) => keep(index, result));
                // Cancelled or closed at the last moment: nothing further may start.
                if (stopped()) return reset();
                finished();
            };
            composer.$wire.uploadMultiple(type, ready, all as Stop, failed, progress(0, 1), reset);
            return;
        }

        const next = (index: number) => {
            const file = ready[index];
            if (stopped()) return reset();
            if (!file) return finished();
            // Start after Livewire has drained its current upload callback.
            const done = (result?: unknown) => {
                keep(index, Array.isArray(result) ? result[0] : result);
                queueMicrotask(() => next(index + 1));
            };
            composer.$wire.upload(type, file, done as Stop, failed, progress(index, ready.length), reset);
        };
        next(0);
    }
}

export function wirechatAttachments(type: Field) {
    return component<Composer, ComposerState>()({
        // Repeated Alpine scopes must not share element-bound accessor descriptors.
        __proto__: null,
        handleFileSelect(event: Event) {
            const input = event.target;
            if (!(input instanceof HTMLInputElement)) return;
            const files = Array.from(input.files ?? []);
            input.value = '';
            if (this.transfer.field || this.sending || !files.length) return;

            const valid = accepted(this, type, files);
            if (valid.length) this.uploadFiles(valid);
        },

        uploadFiles(files: File[]) {
            uploadFiles(this, type, files);
        },

        removeUpload(filename: string) {
            this.originals?.().delete(filename);
            this.$wire.removeUpload(type, filename);
        },

        reordering: false,
        dragged: false,
        /** The keyboard way to reorder: one place earlier or later. */
        move(button: HTMLElement) {
            const item = button.closest<HTMLElement>('[data-wc-upload]');
            const names = uploadNames(this.$root);
            const from = names.indexOf(item?.dataset.wcUpload ?? '');
            return this.place(from, from + Number(button.dataset.wcMove), button.dataset.wcMove);
        },
        async place(from: number, to: number, focus?: string) {
            const names = uploadNames(this.$root);
            if (this.reordering || this.transfer.field || this.sending || from === to
                || from < 0 || to < 0 || from >= names.length || to >= names.length) return;
            const [name] = names.splice(from, 1) as [string];
            names.splice(to, 0, name);
            const root = this.$root;
            const item = () => root.querySelector<HTMLElement>(`[data-wc-upload="${CSS.escape(name)}"]`);
            const label = item()?.dataset.wcUploadName ?? '';
            this.reordering = true;
            try {
                await this.$wire.reorderUploads(type, names);
            } finally {
                this.reordering = false;
            }
            this.$nextTick(() => {
                const status = root.querySelector('[data-wc-moved]');
                if (status) {
                    status.textContent = (root.dataset.moved ?? '').replace(':file', label)
                        .replace(':position', String(to + 1)).replace(':total', String(names.length));
                }
                if (!focus) return;
                // At an end the button just used is disabled; its partner is not.
                const buttons = [...item()?.querySelectorAll<HTMLButtonElement>('[data-wc-move]') ?? []];
                (buttons.find(button => button.dataset.wcMove === focus && !button.disabled)
                    ?? buttons.find(button => !button.disabled))?.focus();
            });
        },
        /** Dragging with the mouse, or on touch after a short hold so that the row still scrolls. */
        dragStart(event: PointerEvent) {
            if (this.reordering || this.transfer.field || this.sending) return;
            this.dragged = false;
            dragUpload(this.$root, event, (from, to) => {
                this.dragged = true;
                void this.place(from, to);
            });
        },
        /** A drag ends with a click, which must not open the viewer. */
        afterDrag(event: Event) {
            if (!this.dragged) return;
            this.dragged = false;
            event.preventDefault();
            event.stopPropagation();
        },
    });
}
