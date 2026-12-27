import type { Picker } from 'emoji-picker-element';
import { component, type Stop } from './alpine';
import { compressionChoice, compressPhoto, isPhoto, rememberCompression, type CompressionChoice, type CompressionRules } from './compress';
import { draftKey, keepDraft } from './draft';
import { followLayer } from './layers';
import { dragUpload, uploadNames } from './reorder';

type Field = 'files' | 'media';
type Progress = (event: CustomEvent<{ progress: number }>) => void;

interface UploadRules {
    extensions: string[];
    maxBytes: number;
    tooMany: string;
    tooLarge: string;
    invalidType: string;
}

interface UploadOptions extends Record<Field, UploadRules> {
    failed: string;
    batchSize: number;
    maxUploads: number | null;
    maxPostBytes: number;
    dropBusy: string;
    dropUnavailable: string;
    compression?: CompressionRules | null;
}

interface Transfer {
    field: Field | null;
    progress: number;
    transmitting: boolean;
    disposed: boolean;
    /** Raised by cancelling, so that work still under way gives up. */
    attempt?: number;
}

/** A picked photo, kept so that the choice to compress it can still be changed. */
interface Original {
    file: File;
    sent: string;
}

interface Composer {
    $el: HTMLElement;
    $hook(name: 'morph', callback: (event: { toEl: HTMLElement }) => void): Stop;
    $hook(name: 'morphed', callback: Stop): Stop;
    body: string | null;
    media: unknown[];
    files: unknown[];
    sendMessage(): Promise<void>;
    removeReply(): Promise<void>;
    sendAttempt: string | null;
    wasSent(text: string, seconds: number): Promise<boolean>;
    $set(field: 'body', value: string, live: false): void;
    mentionIds?: number[];
    $set(field: 'mentionIds', value: number[], live: false): void;
    interceptMessage(name: 'sendMessage', callback: (hooks: {
        onSend(handler: Stop): void;
        onCancel(handler: Stop): void;
        onFailure(handler: Stop): void;
        onError(handler: Stop): void;
        onSuccess(handler: (hooks: { onSync(handler: Stop): void }) => void): void;
    }) => void): Stop;
    upload(field: Field, file: File, done: Stop, failed: Stop, progress: Progress, cancel: Stop): void;
    uploadMultiple(field: Field, files: File[], done: Stop, failed: Stop, progress: Progress, cancel: Stop): void;
    cancelUpload(field: Field): void;
    removeUpload(field: Field, filename: string, done?: Stop, failed?: Stop): void;
    reorderUploads(field: Field, names: string[]): Promise<void>;
}

function submitsOnEnter(event: KeyboardEvent) {
    // IME confirmation and Shift+Enter must keep the browser's default action.
    if (event.shiftKey || event.isComposing || event.keyCode === 229) return false;
    event.preventDefault();
    return !event.repeat;
}

export function wirechatEditor(focus = true) {
    return component<unknown, { $el: HTMLTextAreaElement }>()({
        init() {
            if (!focus) return;
            const input = this.$el;
            this.$nextTick(() => {
                if (!input.isConnected) return;
                input.focus();
                input.setSelectionRange(input.value.length, input.value.length);
            });
        },
        saveOnEnter(event: KeyboardEvent) {
            if (submitsOnEnter(event) && !this.$el.readOnly) this.$el.form?.requestSubmit();
        },
    });
}

export function wirechatComposer(footer: HTMLElement, uploadOptions: UploadOptions) {
    const transfer: Transfer = { field: null, progress: 0, transmitting: false, disposed: false };
    const originals = new Map<string, Original>();

    return component<Composer>()({
        openEmojiPicker: false,
        emojiPickerMounted: false,
        footer,
        transfer,
        originals: () => originals,
        compression: compressionChoice(),
        uploadOptions,
        sending: false,
        layer: undefined as ReturnType<typeof followLayer> | undefined,
        init() {
            this.layer = followLayer(this.$el, () => { this.openEmojiPicker = false; });
            this.$watch('openEmojiPicker', () => this.layer?.set(this.openEmojiPicker));
        },
        destroy() {
            this.layer?.stop();
            this.transfer.disposed = true;
            if (this.transfer.field && this.transfer.transmitting) {
                this.$wire.cancelUpload(this.transfer.field);
            }
        },
        /**
         * Files pasted into the composer. A clipboard that also holds text, as of a
         * spreadsheet or a document, is pasted as text the way the browser does it.
         */
        pasteFiles(event: ClipboardEvent) {
            const clipboard = event.clipboardData;
            const files = Array.from(clipboard?.files ?? []);
            if (!clipboard || !files.length || event.defaultPrevented) return;
            // Copying a file in a file manager also puts its name there as text.
            const names = new Set(files.map(file => file.name));
            const text = clipboard.getData('text/plain').split(/\r\n|\r|\n/).map(line => line.trim()).filter(Boolean);
            if (text.some(line => !names.has(line.slice(line.lastIndexOf('/') + 1)))) return;
            event.preventDefault();
            this.acceptDrop(new CustomEvent('wc-drop', { detail: { files } }));
        },
        /** Files dropped onto the chat: photos and videos first, then other files. */
        acceptDrop(event: CustomEvent<{ files: File[] }>) {
            const options = this.uploadOptions;
            if (this.transfer.field || this.sending) return warn(this, options.dropBusy);
            if (!options.media.extensions.length && !options.files.extensions.length) return warn(this, options.dropUnavailable);

            const media: File[] = [];
            const files: File[] = [];
            for (const file of event.detail.files) {
                const extension = extensionOf(file);
                if (options.media.extensions.includes(extension)) media.push(file);
                else if (options.files.extensions.includes(extension)) files.push(file);
                else warn(this, options.media.extensions.length ? options.media.invalidType : options.files.invalidType);
            }
            const first = media.length ? accepted(this, 'media', media) : [];
            const second = files.length ? accepted(this, 'files', files, first.length) : [];
            const rest = second.length ? () => uploadFiles(this, 'files', second) : undefined;
            if (first.length) uploadFiles(this, 'media', first, rest);
            else rest?.();
        },
        cancelTransfer() {
            const { field, transmitting } = this.transfer;
            if (!field) return;
            this.transfer.attempt = (this.transfer.attempt ?? 0) + 1;
            if (transmitting) return this.$wire.cancelUpload(field);
            this.transfer.field = null;
            this.transfer.progress = 0;
        },
        /** Sends the attached photos again, made as the new choice says. */
        async setCompression(key: keyof CompressionChoice, value: boolean) {
            this.compression[key] = value;
            rememberCompression(this.compression);
            if (this.transfer.field || this.sending) return;
            // The strip, and with it the scope that called, leaves the page while its
            // photos are replaced: keep what is needed from it.
            const wire = this.$wire;
            const host = this.footer;
            const composer: Uploading = {
                transfer: this.transfer, uploadOptions: this.uploadOptions, sending: false, $wire: wire,
                compression: this.compression, originals: () => originals,
                $dispatch: (name, detail) => host.dispatchEvent(new CustomEvent(name, { bubbles: true, detail })),
            };
            const strip = this.footer.querySelector<HTMLElement>('[data-wc-media-strip]');
            if (!strip) return;
            const names = uploadNames(strip);
            const wanted = sentAs(composer);
            const held = names.filter(name => {
                const original = originals.get(name);
                if (!original || original.sent === wanted) return false;
                // Uncompressed it might be too large to send at all.
                if (wanted !== 'original' || original.file.size <= composer.uploadOptions.media.maxBytes) return true;
                warn(composer, composer.uploadOptions.media.tooLarge);
                return false;
            });
            if (!held.length) return;
            const files = held.map(name => originals.get(name)!.file);
            const transfer = composer.transfer;
            transfer.field = 'media';
            const attempt = transfer.attempt;
            for (const name of held) {
                await new Promise<void>(resolve => wire.removeUpload('media', name, () => resolve(), () => resolve()));
                originals.delete(name);
            }
            transfer.field = null;
            if (transfer.disposed || transfer.attempt !== attempt) return;
            const added: string[] = [];
            uploadFiles(composer, 'media', files, () => {
                // Uploading again puts them last: back to their places.
                const order = names.map(name => held.includes(name) ? added[held.indexOf(name)] : name);
                if (order.every(Boolean)) void wire.reorderUploads('media', order as string[]);
            }, added);
        },
        cancelReply() {
            this.footer.querySelector<HTMLTextAreaElement>('textarea[name=message]')?.focus({ preventScroll: true });
            this.$wire.removeReply();
        },
        toggleEmojiPicker() {
            // Connecting the custom element starts its data request. Defer
            // that work until first use, then keep the selected tab and search.
            this.emojiPickerMounted = true;
            this.openEmojiPicker = !this.openEmojiPicker;
        },
        configureEmojiPicker(picker: Picker, labels: Picker['i18n']) {
            picker.i18n = labels;
        },
        insertEmoji(emoji?: string) {
            const input = this.footer.querySelector<HTMLTextAreaElement>('textarea[name=message]');
            if (!input || !emoji) return;
            input.setRangeText(emoji, input.selectionStart, input.selectionEnd, 'end');
            input.dispatchEvent(new Event('input', { bubbles: true }));
        },
    });
}

type ComposerState = ReturnType<typeof wirechatComposer>;

export function wirechatDraft(body?: string | null) {
    let stopMorph: Stop | undefined;
    let stop: Stop | undefined;
    let sizes: ResizeObserver | undefined;
    let frame: number | undefined;
    let kept: ReturnType<typeof keepDraft> | undefined;
    return component<Composer, ComposerState & { $refs: { body: HTMLTextAreaElement } }>()({
        // Older published forms pass an entangled body. New forms bind the wire
        // property directly, so a detached widget has no second draft to sync.
        body,
        init() {
            // Resetting a multiline draft to one row during a morph can
            // briefly expose an unread message and clamp the scroll offset.
            stopMorph = this.$wire.$hook?.('morph', ({ toEl }) => {
                const input = this.$refs.body;
                if (!input?.id || !input.style.height) return;
                const next = toEl.querySelector<HTMLTextAreaElement>('textarea[x-ref="body"]');
                if (next?.id === input.id && !next.style.height) next.style.height = input.style.height;
            });
            // A deferred value restored after a visit changes without an input event.
            const resize = () => {
                if (frame !== undefined) return;
                frame = requestAnimationFrame(() => {
                    frame = undefined;
                    const input = this.$refs.body;
                    if (!input?.isConnected || !input.clientWidth) return;
                    if (input.value) this.resizeDraft();
                    else input.style.removeProperty('height');
                });
            };
            stop = this.$wire.$hook?.('morphed', resize);
            if ('ResizeObserver' in window) {
                let width = 0;
                sizes = new ResizeObserver(([entry]) => {
                    if (entry && width !== entry.contentRect.width) {
                        width = entry.contentRect.width;
                        resize();
                    }
                });
                // The field itself: the send button narrows it while the form keeps its width.
                sizes.observe(this.$refs.body);
            }
            resize();
            const { wcDraftScope: scope, wcDraftChat: chat } = this.$el.dataset ?? {};
            if (!scope || !chat || !this.$refs.body) return;
            kept = keepDraft(draftKey(scope, chat), this.$refs.body, this.$wire);
            // After a visit restored by Back has put its own text in place.
            this.$nextTick(() => void kept?.restore(() => this.resizeDraft()));
        },
        destroy() {
            kept?.stop();
            stopMorph?.();
            stop?.();
            sizes?.disconnect();
            if (frame !== undefined) cancelAnimationFrame(frame);
        },
        focusDraft(event: Event) {
            if (event.target === this.$wire.$el || event.target === window) {
                this.$refs.body?.focus({ preventScroll: true });
            }
        },
        resizeDraft() {
            const input = this.$refs.body;
            // Reading scrollHeight forces layout. Keep the form's space
            // until the measurement finishes, even within a single frame.
            const form = input.form;
            const minimum = form?.style.minHeight;
            if (form) form.style.minHeight = form.offsetHeight + 'px';
            input.style.height = 'auto';
            input.style.height = input.scrollHeight + 'px';
            if (form) form.style.minHeight = minimum ?? '';
        },
        hasDraftContent() {
            const body = this.body === undefined ? this.$wire.body : this.body;
            return Boolean(body?.trim() || this.$wire.media.length || this.$wire.files.length);
        },
        sendOnEnter(event: KeyboardEvent) {
            if (submitsOnEnter(event)) this.sendDraft();
        },
        async sendDraft() {
            if (this.transfer.field || this.sending) return;
            if (this.hasDraftContent()) {
                this.sending = true;
                const input = this.$refs.body;
                let rejected = false;
                const markRejected = () => { rejected = true };
                const stop = this.$wire.interceptMessage('sendMessage', ({ onSend, onSuccess, onCancel, onFailure, onError }) => {
                    let submitted: string;
                    onCancel(markRejected);
                    onFailure(markRejected);
                    onError(markRejected);
                    onSend(() => { submitted = input.value });
                    onSuccess(({ onSync }) => {
                        // A successful send clears the submitted text. Keep later typing
                        // in the same Alpine transaction, before the next queued update.
                        const next = input.value;
                        if (!input.isConnected || next === submitted) return;
                        onSync(() => {
                            if (this.$wire.body === null) this.$wire.body = next;
                        });
                    });
                });
                const wire = this.$wire;
                const attempt = wire.sendAttempt;
                const draft = kept;
                draft?.sending();
                try {
                    await wire.sendMessage();
                } catch (error) {
                    // Livewire already reported the transport error or cancellation.
                    // Preserve its dialog and access recheck. Surface unrelated failures.
                    if (!rejected) throw error;
                } finally {
                    stop();
                    this.sending = false;
                    // Only the server changes the attempt, after accepting a message.
                    draft?.settle(wire.sendAttempt !== attempt);
                }
            }
        }
    });
}

interface Uploading {
    transfer: Transfer;
    uploadOptions: UploadOptions;
    sending: boolean;
    $wire: Composer;
    compression?: CompressionChoice;
    originals?(): Map<string, Original>;
    $dispatch(name: string, detail: object): void;
}

const extensionOf = (file: File) => {
    const dot = file.name.lastIndexOf('.');
    return dot < 0 ? '' : file.name.slice(dot + 1).toLowerCase();
};

const warn = (composer: Uploading, message: string) => composer.$dispatch('wirechat-toast', { type: 'warning', message });

/** How photos are sent with the current choice: their longest side, or as they are. */
function sentAs(composer: Uploading) {
    const rules = composer.uploadOptions.compression;
    const choice = composer.compression;
    return rules && choice?.on ? String(choice.hd ? rules.hdSide : rules.side) : 'original';
}

/** The files of one field that pass its rules, within the remaining upload count. */
function accepted(composer: Uploading, type: Field, files: File[], taken = 0) {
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

function uploadFiles(composer: Uploading, type: Field, files: File[], after?: Stop, added?: string[]) {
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
