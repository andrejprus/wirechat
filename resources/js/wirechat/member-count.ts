import { component } from './alpine';

/** The member count in a group's header, updated without rendering the chat. */
export function wirechatMemberCount(conversation: string) {
    return component()({
        update(detail: { conversation: string; text: string }) {
            if (detail.conversation === conversation) this.$el.textContent = detail.text;
        },
    });
}
