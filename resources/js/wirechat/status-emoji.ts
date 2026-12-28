// The emoji of one's own status, chosen in the emoji picker. It is saved with the form.
import { component } from './alpine';
import { emojiPopover } from './emoji-popover';

export function wirechatStatusEmoji() {
    return component<{ emoji: string }>()({
        ...emojiPopover(),
        emojiOpen: false,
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
            this.closeEmoji();
        },
        pasteEmoji(event: ClipboardEvent) {
            const text = event.clipboardData?.getData('text').trim();
            if (text) this.$wire.emoji = text.slice(0, 16);
        },
        clearEmoji() {
            this.$wire.emoji = '';
            this.$refs.trigger?.focus();
        },
        destroy() {
            this.disposeEmojiPicker();
        },
    });
}
