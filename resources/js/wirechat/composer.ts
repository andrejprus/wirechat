// The footer of a chat: the state shared by a new message, a reply and an edit.
import { focusInPlace } from './dom';
import type { Picker } from 'emoji-picker-element';
import { component } from './alpine';
import { compressionChoice, rememberCompression, type CompressionChoice } from './compress';
import { accepted, extensionOf, sentAs, uploadFiles, warn, type Uploading } from './composer-uploads';
import type { Composer, Original, Transfer, UploadOptions } from './composer-wire';
import { emojiPickerReady, loadEmojiPicker, watchEmojiPicker } from './emoji';
import { taggedIds } from './photo-editor';
import { followLayer } from './layers';
import { uploadNames } from './reorder';

export { wirechatDraft } from './composer-draft';
export { wirechatEditor } from './composer-editor';
export { wirechatAttachments } from './composer-uploads';

export function wirechatComposer(footer: HTMLElement, uploadOptions: UploadOptions) {
    const transfer: Transfer = { field: null, progress: 0, transmitting: false, disposed: false };
    const originals = new Map<string, Original>();
    let stopWatchingPicker: (() => void) | undefined;

    return component<Composer>()({
        openEmojiPicker: false,
        emojiPickerMounted: false,
        /** What the panel shows: a spinner while loading, the emoji once ready, or a retry. */
        emojiPickerState: '' as '' | 'loading' | 'ready' | 'failed',
        footer,
        transfer,
        originals: () => originals,
        compression: compressionChoice(),
        uploadOptions,
        sending: false,
        /** A message that got no answer waits to be sent again. */
        resending: false,
        saving: false,
        opening: false,
        layer: undefined as ReturnType<typeof followLayer> | undefined,
        init() {
            this.layer = followLayer(this.$el, () => { this.openEmojiPicker = false; });
            this.$watch('openEmojiPicker', () => {
                this.layer?.set(this.openEmojiPicker);
                // Published views may open it without toggleEmojiPicker().
                if (this.openEmojiPicker) this.prepareEmojiPicker();
            });
            // Whoever types may want an emoji next: have the script there before the tap.
            this.$el.addEventListener?.('input', () => {
                if (this.$el.querySelector('[data-emoji-button]')) void loadEmojiPicker().catch(() => {});
            }, { once: true });
            // The other field is another destination, so choosing starts anew.
            this.$watch('$wire.editingMessageId', () => { this.openEmojiPicker = false; });
            // Nothing is left to send again once the last photo is gone or sent.
            this.$watch('$wire.media', () => { if (!this.$wire.media?.length) originals.clear(); });
        },
        destroy() {
            this.layer?.stop();
            stopWatchingPicker?.();
            this.transfer.disposed = true;
            if (this.transfer.field && this.transfer.transmitting) {
                this.$wire.cancelUpload(this.transfer.field);
            }
        },
        /** Loads the newest message that can be edited into the composer. */
        async editLast() {
            if (this.opening) return;
            this.opening = true;
            try {
                await this.$wire.editLastMessage();
            } finally {
                this.opening = false;
            }
        },
        /** A rejected text keeps the editor open, and so does a failed request. */
        async saveEdit() {
            if (this.saving) return;
            const wire = this.$wire;
            this.saving = true;
            try {
                await wire.updateMessage();
            } finally {
                this.saving = false;
            }
            if (wire.editingMessageId == null) this.focusDraftField();
        },
        async cancelEdit() {
            if (this.saving) return;
            // An Enter right after Escape must not save the edit being dropped.
            this.saving = true;
            try {
                await this.$wire.cancelEditingMessage();
            } finally {
                this.saving = false;
            }
            this.focusDraftField();
        },
        escapeEdit(event: KeyboardEvent) {
            // Never the chat's or a drawer's Escape. One that ends composing stays with the input method.
            event.stopPropagation();
            if (event.isComposing || event.keyCode === 229) return;
            event.preventDefault();
            if (this.openEmojiPicker) this.openEmojiPicker = false;
            else void this.cancelEdit();
        },
        onReplyChosen(event: Event) {
            if (event.target === this.$wire.$el) void this.cancelEdit();
        },
        focusDraftField() {
            // The field is hidden until the response has been rendered.
            requestAnimationFrame(() => focusInPlace(this.footer.querySelector<HTMLTextAreaElement>('textarea[name=message]')));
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
            // Attachments belong to a new message.
            if (this.$wire.editingMessageId != null) return warn(this, options.dropUnavailable);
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
            // New uploads get new names: what was drawn and who was tagged go with them.
            const edits = held.map(name => originals.get(name)!.edit);
            const tagged = held.map(name => taggedIds(strip.querySelector<HTMLElement>(`[data-wc-edit-photo="${CSS.escape(name)}"]`)));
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
                // A photo still too large is left out, so match by file and not by place.
                const renamed: string[] = [];
                added.forEach(name => {
                    const original = originals.get(name);
                    const index = original ? files.indexOf(original.file) : -1;
                    if (!original || index < 0) return;
                    renamed[index] = name;
                    original.edit = edits[index];
                    if (tagged[index]?.length) void wire.applyPhotoEdit(name, null, tagged[index]);
                });
                // Uploading again puts them last: back to their places.
                const order = names.map(name => held.includes(name) ? renamed[held.indexOf(name)] : name);
                void wire.reorderUploads('media', order.filter((name): name is string => Boolean(name)));
            }, added);
        },
        cancelReply() {
            focusInPlace(this.footer.querySelector<HTMLTextAreaElement>('textarea[name=message]'));
            this.$wire.removeReply();
        },
        toggleEmojiPicker() {
            if (this.openEmojiPicker) {
                this.openEmojiPicker = false;
                return;
            }
            // On a touch screen the keyboard would cover part of the picker.
            const field = document.activeElement;
            if (window.matchMedia?.('(pointer: coarse)').matches && field instanceof HTMLTextAreaElement) field.blur();
            // The panel opens at the tap and shows a spinner until the emoji are there.
            this.openEmojiPicker = true;
            this.prepareEmojiPicker();
        },
        /**
         * Connecting the custom element starts its data request, so it is mounted on
         * first use and then kept, with its tab and search.
         */
        prepareEmojiPicker() {
            if (this.emojiPickerState === 'loading' || this.emojiPickerState === 'ready') return;
            const mount = () => {
                if (!this.transfer.disposed) this.emojiPickerMounted = true;
            };
            const load = () => {
                if (emojiPickerReady()) return mount();
                void loadEmojiPicker().then(mount, () => { this.emojiPickerState = 'failed'; });
            };
            const failed = this.emojiPickerState === 'failed';
            this.emojiPickerState = 'loading';
            if (!failed || !this.emojiPickerMounted) return load();
            // An element that could not read its data never tries again: take a new one.
            stopWatchingPicker?.();
            this.emojiPickerMounted = false;
            void this.$nextTick(load);
        },
        configureEmojiPicker(picker: Picker, labels: Picker['i18n']) {
            picker.i18n = labels;
            stopWatchingPicker?.();
            stopWatchingPicker = watchEmojiPicker(picker, shown => { this.emojiPickerState = shown ? 'ready' : 'failed'; });
        },
        insertEmoji(emoji?: string) {
            const field = this.$wire.editingMessageId == null ? 'textarea[name=message]' : 'textarea[data-wc-edit-field]';
            const input = this.footer.querySelector<HTMLTextAreaElement>(field);
            if (!input || input.readOnly || !emoji) return;
            input.setRangeText(emoji, input.selectionStart, input.selectionEnd, 'end');
            input.dispatchEvent(new Event('input', { bubbles: true }));
        },
    });
}
