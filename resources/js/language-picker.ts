// On a narrow field the system picker can clip even a two-word name. The
// caption wraps the selected option and leaves all interaction to the select.
export function showLanguage(select: HTMLSelectElement, value: string | null = select.value) {
    const caption = select.nextElementSibling;
    if (!(caption instanceof HTMLElement) || !caption.classList.contains('app-locale-caption')) return;

    const current = [...select.options].find(option => option.value === (value ?? ''));
    caption.lang = current?.lang || document.documentElement.lang;
    caption.textContent = current?.label ?? '';
}

// A leading flag hides the native name from the browser's prefix search.
// Only an open, customizable select gives its options DOM focus. The system
// picker and the browser's confirmation and cancellation keys stay native.
const searches = new WeakMap<HTMLSelectElement, { text: string; time: number; option: HTMLOptionElement }>();

function fold(text: string) {
    return text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
}

document.addEventListener('keydown', event => {
    const current = event.target;
    if (!(current instanceof HTMLOptionElement)) return;
    const select = current.parentElement;
    if (!(select instanceof HTMLSelectElement) || !select.classList.contains('app-locale')) return;

    const previous = searches.get(select);
    searches.delete(select);
    if (event.defaultPrevented || event.isComposing || event.altKey || event.ctrlKey || event.metaKey
        || !/^\p{L}$/u.test(event.key) || !CSS.supports('selector(:open)') || !select.matches(':open')) return;

    const key = fold(event.key);
    const prefix = previous?.option === current && event.timeStamp - previous.time < 800 ? previous.text : '';
    const options = [...select.options];
    const matches = (option: HTMLOptionElement, text: string) =>
        !option.disabled && fold(option.label.replace(/^\p{Regional_Indicator}{2}\s+/u, '')).startsWith(text);

    // Refine a prefix, or cycle from the highlighted option on repeated letters.
    let text = prefix + key;
    let match = prefix && options.find(option => matches(option, text));
    if (!match) {
        text = key;
        const next = current.index + 1;
        match = [...options.slice(next), ...options.slice(0, next)].find(option => matches(option, key));
    }

    if (!match) return;
    event.preventDefault();
    match.focus();
    searches.set(select, { text, time: event.timeStamp, option: match });
});
