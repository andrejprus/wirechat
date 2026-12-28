// The emoji of one's own status, chosen in the emoji picker. It is saved with the form.
import { component } from './alpine';
import { emojiPopover } from './emoji-popover';

export function wirechatStatusEmoji() {
    return component<{ emoji: string; pasteEmoji(pasted: string): Promise<void> }>()({
        ...emojiPopover(),
        emojiOpen: false,
        /** A choice made here since a paste was refused: that message no longer says anything. */
        emojiChosen: false,
        toggleEmoji() {
            this.emojiOpen = !this.emojiOpen;
            if (this.emojiOpen) this.prepareEmojiPicker();
        },
        closeEmoji() {
            this.emojiOpen = false;
            this.$refs.trigger?.focus();
        },
        /** Escape closes the picker alone, not the window around it. */
        escapeEmoji(event: KeyboardEvent) {
            if (!this.emojiOpen) return;
            event.preventDefault();
            event.stopPropagation();
            this.closeEmoji();
        },
        // The name the emoji catalogue calls on a choice.
        insertEmoji(unicode: string) {
            this.$wire.emoji = unicode;
            this.emojiChosen = true;
            this.closeEmoji();
        },
        // The server knows which emoji there are: it takes a pasted one or keeps the last.
        pasteEmoji(event: ClipboardEvent) {
            const text = event.clipboardData?.getData('text').trim();
            if (!text) return;
            this.emojiChosen = false;
            // Far longer than any emoji, so what is cut off could never have been one.
            void this.$wire.pasteEmoji(text.slice(0, 64));
        },
        clearEmoji() {
            this.$wire.emoji = '';
            this.emojiChosen = true;
            this.$refs.trigger?.focus();
        },
        destroy() {
            this.disposeEmojiPicker();
        },
    });
}
