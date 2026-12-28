// The footer of a chat: the state shared by a new message, a reply and an edit.
import { focusInPlace } from './dom';
import { component } from './alpine';
import { accepted, extensionOf, uploadFiles, warn } from './composer-uploads';
import type { Composer, Original, Transfer, UploadOptions } from './composer-wire';
import { emojiPicker, loadEmojiPicker } from './emoji';
import { followLayer } from './layers';

export { wirechatDraft } from './composer-draft';
export { wirechatEditor } from './composer-editor';
export { wirechatAttachments } from './composer-uploads';

export function wirechatComposer(footer: HTMLElement, uploadOptions: UploadOptions) {
    const transfer: Transfer = { field: null, progress: 0, transmitting: false, disposed: false };
    const originals = new Map<string, Original>();

    return component<Composer>()({
        openEmojiPicker: false,
        ...emojiPicker(),
        footer,
        transfer,
        originals: () => originals,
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
            this.disposeEmojiPicker();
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
        insertEmoji(emoji?: string) {
            const field = this.$wire.editingMessageId == null ? 'textarea[name=message]' : 'textarea[data-wc-edit-field]';
            const input = this.footer.querySelector<HTMLTextAreaElement>(field);
            if (!input || input.readOnly || !emoji) return;
            input.setRangeText(emoji, input.selectionStart, input.selectionEnd, 'end');
            input.dispatchEvent(new Event('input', { bubbles: true }));
        },
    });
}
