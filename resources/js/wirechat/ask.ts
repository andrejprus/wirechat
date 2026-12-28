/*
 * The styled question that stands in for confirm() and prompt(). The dialog is
 * printed by @wirechatAssets, so a bundle of its own asks through an event.
 */

/** Where a link to another site really leads. */
export interface Link {
    url: string;
    /** As the browser connects to it, so punycode for letters outside ASCII. */
    host: string;
    /** The letters a punycode host spells. */
    unicode: string;
    insecure: boolean;
    userinfo: boolean;
    ip: boolean;
    idn: boolean;
    mixed: boolean;
}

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
    /** Asks about opening a link, with Copy and Open in place of the one button. */
    link?: Link;
}

export type Asked = CustomEvent<Question & { answer(confirmed: boolean): void }>;

/** Resolves to false unless it was confirmed, also where no dialog is on the page. */
export function askConfirm(question: Question): Promise<boolean> {
    return new Promise(answer => {
        const event = new CustomEvent('wirechat-confirm', { cancelable: true, detail: { ...question, answer } });
        if (window.dispatchEvent(event)) answer(false);
    });
}
