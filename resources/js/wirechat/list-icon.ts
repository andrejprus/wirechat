// The picture of a contact list, chosen in the emoji picker.
import { component } from './alpine';
import { emojiPopover } from './emoji-popover';

export function wirechatListIcon() {
    return component<{ chooseIcon(icon: string): void }>()({
        ...emojiPopover(),
        iconsOpen: false,
        toggleIcons() {
            this.iconsOpen = !this.iconsOpen;
            if (this.iconsOpen) this.prepareEmojiPicker();
        },
        closeIcons() {
            this.iconsOpen = false;
            this.$refs.trigger?.focus();
        },
        // The name the emoji catalogue calls on a choice.
        insertEmoji(unicode: string) {
            this.$wire.chooseIcon(unicode);
            this.closeIcons();
        },
        destroy() {
            this.disposeEmojiPicker();
        },
    });
}
