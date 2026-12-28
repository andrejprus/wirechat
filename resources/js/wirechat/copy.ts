import { askConfirm } from './ask';
import { focusInPlace } from './dom';

function copyWithSelection(value: string) {
    if (typeof document.execCommand !== 'function') return false;

    const active = document.activeElement;
    const field = document.createElement('textarea');
    field.value = value;
    field.readOnly = true;
    field.tabIndex = -1;
    field.setAttribute('aria-hidden', 'true');
    field.style.cssText = 'position:fixed;top:0;left:-9999px;width:1px;height:1px;opacity:0';
    document.body.appendChild(field);
    try {
        focusInPlace(field);
        field.select();
        field.setSelectionRange(0, value.length);
        return document.execCommand('copy');
    } catch {
        return false;
    } finally {
        field.remove();
        if (active instanceof HTMLElement) focusInPlace(active);
    }
}

export function wirechatCopy() {
    return {
        // Alpine installs element-bound getters on each row. A null prototype keeps
        // V8 from retaining the first detached chat through the shared object shape.
        __proto__: null,
        async copy(value: string, success: string, prompt: string) {
            let copied = false;
            if (window.isSecureContext && navigator.clipboard?.writeText) {
                try {
                    await navigator.clipboard.writeText(value);
                    copied = true;
                } catch {
                    // Browser policy can reject clipboard access even on HTTPS.
                }
            }

            if (copied || copyWithSelection(value)) {
                window.dispatchEvent(new CustomEvent('wirechat-toast', {
                    detail: { type: 'success', message: success },
                }));
            } else {
                void askConfirm({ message: prompt, value });
            }
        },
    };
}
