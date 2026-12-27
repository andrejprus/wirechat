import { component } from './alpine';

const carriesFiles = (event: DragEvent) => Array.from(event.dataTransfer?.types ?? []).includes('Files');

/**
 * Files dragged onto the chat go to its composer. A drag without files, such as
 * a text selection, is left alone.
 */
export function wirechatDropZone() {
    return component()({
        over: false,
        depth: 0,
        dragEnter(event: DragEvent) {
            if (!carriesFiles(event)) return;
            event.preventDefault();
            this.depth++;
            this.over = true;
        },
        dragOver(event: DragEvent) {
            if (!carriesFiles(event)) return;
            // Without this the browser opens the dropped file.
            event.preventDefault();
            if (event.dataTransfer) event.dataTransfer.dropEffect = 'copy';
        },
        dragLeave(event: DragEvent) {
            if (!carriesFiles(event)) return;
            this.depth = Math.max(0, this.depth - 1);
            this.over = this.depth > 0;
        },
        drop(event: DragEvent) {
            if (!carriesFiles(event)) return;
            event.preventDefault();
            this.depth = 0;
            this.over = false;
            const files = Array.from(event.dataTransfer?.files ?? []);
            if (!files.length) return;
            const composer = this.$root.querySelector('[data-wc-composer]');
            if (composer) composer.dispatchEvent(new CustomEvent('wc-drop', { detail: { files } }));
            else this.$dispatch('wirechat-toast', { type: 'warning', message: this.$root.dataset.unavailable });
        },
    });
}

/**
 * The rest of the page or widget refuses files, so that a drop beside the chat
 * does not make the browser leave the page and lose the draft.
 */
export function wirechatDropGuard() {
    return component()({
        refuse(event: DragEvent) {
            // The chat has already taken the drag, or a file input takes it itself.
            if (!carriesFiles(event) || event.defaultPrevented) return;
            if ((event.target as HTMLInputElement | null)?.type === 'file') return;
            event.preventDefault();
            if (event.dataTransfer) event.dataTransfer.dropEffect = 'none';
        },
    });
}
