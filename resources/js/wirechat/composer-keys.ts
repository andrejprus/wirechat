// The keyboard and the size of the fields of the composer.

export function submitsOnEnter(event: KeyboardEvent) {
    // IME confirmation and Shift+Enter must keep the browser's default action.
    if (event.shiftKey || event.isComposing || event.keyCode === 229) return false;
    event.preventDefault();
    return !event.repeat;
}

/** ArrowUp alone: not while an input method composes, and not held down. */
export function pressedArrowUp(event: KeyboardEvent) {
    return !event.shiftKey && !event.altKey && !event.ctrlKey && !event.metaKey
        && !event.repeat && !event.isComposing && event.keyCode !== 229;
}

/** Makes a text field as tall as its text. */
export function fitField(input: HTMLTextAreaElement) {
    // Reading scrollHeight forces layout. Keep the form's space
    // until the measurement finishes, even within a single frame.
    const form = input.form;
    const minimum = form?.style.minHeight;
    if (form) form.style.minHeight = form.offsetHeight + 'px';
    input.style.height = 'auto';
    input.style.height = input.scrollHeight + 'px';
    if (form) form.style.minHeight = minimum ?? '';
}
