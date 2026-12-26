import { component, type Stop } from './alpine';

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
}

interface Transfer {
    field: Field | null;
    progress: number;
    transmitting: boolean;
    disposed: boolean;
}

interface Composer {
    $el: HTMLElement;
    body: string | null;
    media: unknown[];
    files: unknown[];
    sendMessage(): Promise<void>;
    removeReply(): Promise<void>;
    interceptMessage(name: 'sendMessage', callback: (hooks: {
        onSend(handler: Stop): void;
        onSuccess(handler: (hooks: { onSync(handler: Stop): void }) => void): void;
    }) => void): Stop;
    upload(field: Field, file: File, done: Stop, failed: Stop, progress: Progress, cancel: Stop): void;
    uploadMultiple(field: Field, files: File[], done: Stop, failed: Stop, progress: Progress, cancel: Stop): void;
    cancelUpload(field: Field): void;
    removeUpload(field: Field, filename: string): void;
}

function submitsOnEnter(event: KeyboardEvent) {
    // IME confirmation and Shift+Enter must keep the browser's default action.
    if (event.shiftKey || event.isComposing || event.keyCode === 229) return false;
    event.preventDefault();
    return !event.repeat;
}

export function wirechatEditor() {
    return component<unknown, { $el: HTMLTextAreaElement }>()({
        init() {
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

    return component<Composer>()({
        openEmojiPicker: false,
        footer,
        transfer,
        uploadOptions,
        sending: false,
        destroy() {
            this.transfer.disposed = true;
            if (this.transfer.field && this.transfer.transmitting) {
                this.$wire.cancelUpload(this.transfer.field);
            }
        },
        cancelReply() {
            this.footer.querySelector<HTMLTextAreaElement>('textarea[name=message]')?.focus({ preventScroll: true });
            this.$wire.removeReply();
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

export function wirechatDraft(body: string | null) {
    return component<Composer, ComposerState & { $refs: { body: HTMLTextAreaElement } }>()({
        body,
        focusDraft(event: Event) {
            if (event.target === this.$wire.$el || event.target === window) {
                this.$refs.body?.focus({ preventScroll: true });
            }
        },
        resizeDraft() {
            const input = this.$refs.body;
            input.style.height = 'auto';
            input.style.height = input.scrollHeight + 'px';
        },
        hasDraftContent() {
            return Boolean(this.body?.trim() || this.$wire.media.length || this.$wire.files.length);
        },
        sendOnEnter(event: KeyboardEvent) {
            if (submitsOnEnter(event)) this.sendDraft();
        },
        async sendDraft() {
            if (this.transfer.field || this.sending) return;
            if (this.hasDraftContent()) {
                this.sending = true;
                const input = this.$refs.body;
                const stop = this.$wire.interceptMessage('sendMessage', ({ onSend, onSuccess }) => {
                    let submitted: string;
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
                try {
                    await this.$wire.sendMessage();
                } finally {
                    stop();
                    this.sending = false;
                }
            }
        }
    });
}

export function wirechatAttachments(type: Field) {
    return component<Composer, ComposerState>()({
        // Repeated Alpine scopes must not share element-bound accessor descriptors.
        __proto__: null,
        handleFileSelect(event: Event) {
            const input = event.target;
            if (!(input instanceof HTMLInputElement)) return;
            const { transfer, uploadOptions: options } = this;
            const files = Array.from(input.files ?? []);
            input.value = '';
            if (transfer.field || this.sending || !files.length) return;

            const rules = options[type];
            const remaining = options.maxUploads === null ? files.length
                : Math.max(0, options.maxUploads - this.$wire.files.length - this.$wire.media.length);
            const warn = (message: string) => this.$dispatch('wirechat-toast', { type: 'warning', message });
            if (files.length > remaining) warn(rules.tooMany);

            const valid = files.slice(0, remaining).filter(file => {
                const dot = file.name.lastIndexOf('.');
                const extension = dot < 0 ? '' : file.name.slice(dot + 1).toLowerCase();
                if (file.size > rules.maxBytes) {
                    warn(rules.tooLarge);
                    return false;
                }
                if (!rules.extensions.includes(extension)) {
                    warn(rules.invalidType);
                    return false;
                }
                return true;
            });
            if (valid.length) this.uploadFiles(valid);
        },

        uploadFiles(files: File[]) {
            const { transfer, uploadOptions: options } = this;
            transfer.field = type;
            transfer.progress = 0;
            const reset = () => {
                transfer.field = null;
                transfer.transmitting = false;
                transfer.progress = 0;
            };
            const failed = () => {
                reset();
                if (!transfer.disposed) this.$dispatch('wirechat-toast', { type: 'error', message: options.failed });
            };
            // Allow for multipart headers. S3 and large payloads need individual requests.
            const bytes = files.reduce((total, file) => total + file.size + 1024, 1024);
            const batch = files.length > 1 && files.length <= options.batchSize
                && (options.maxPostBytes <= 0 || bytes <= options.maxPostBytes);
            const progress = (index: number, count: number): Progress => event => {
                transfer.transmitting = event.detail.progress < 100;
                transfer.progress = Math.round((index * 100 + event.detail.progress) / count);
            };
            if (batch) {
                this.$wire.uploadMultiple(type, files, reset, failed, progress(0, 1), reset);
                return;
            }

            const next = (index: number) => {
                const file = files[index];
                if (transfer.disposed || !file) return reset();
                // Start after Livewire has drained its current upload callback.
                const done = () => queueMicrotask(() => next(index + 1));
                this.$wire.upload(type, file, done, failed, progress(index, files.length), reset);
            };
            next(0);
        },

        removeUpload(filename: string) {
            this.$wire.removeUpload(type, filename);
        },
    });
}
