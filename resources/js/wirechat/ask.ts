/*
 * The styled question that stands in for confirm() and prompt(). The dialog is
 * printed by @wirechatAssets, so a bundle of its own asks through an event.
 */

export interface Question {
    message: string;
    /** The button that goes ahead. */
    label?: string | undefined;
    danger?: boolean;
    icon?: Element | null;
    /** A text to copy by hand: the dialog then only closes. */
    value?: string;
    /** What asked, for the phone's Back. */
    owner?: Element;
}

export type Asked = CustomEvent<Question & { answer(confirmed: boolean): void }>;

/** Resolves to false unless it was confirmed, also where no dialog is on the page. */
export function askConfirm(question: Question): Promise<boolean> {
    return new Promise(answer => {
        const event = new CustomEvent('wirechat-confirm', { cancelable: true, detail: { ...question, answer } });
        if (window.dispatchEvent(event)) answer(false);
    });
}
