import { component, register } from './wirechat/alpine';

/** The side card of an administration list: focus moves into it and back to what opened it. */
function adminPeek() {
    let opener: HTMLElement | null = null;

    return component()({
        init() {
            opener = document.activeElement instanceof HTMLElement ? document.activeElement : null;
            this.$nextTick(() => this.$refs.close?.focus());
        },
        destroy() {
            if (opener?.isConnected) opener.focus();
        },
    });
}

register({ adminPeek });
