// A finger held on a page is a gesture of the app: no menu of the browser over a link or a picture.
const FIELD = 'input, textarea, [contenteditable]:not([contenteditable="false"])';

function withhold(event: Event) {
    const { pointerType } = event as PointerEvent;
    const touch = pointerType ? pointerType === 'touch' : window.matchMedia('(pointer: coarse)').matches;
    const target = event.target;
    if (touch && target instanceof Element && !target.closest(FIELD)) event.preventDefault();
}

if (typeof window !== 'undefined' && typeof window.addEventListener === 'function') {
    // Added while the event is on its way, so that it comes after every menu of the app, which
    // takes a prevented press for one that was answered already.
    window.addEventListener('contextmenu', () => window.addEventListener('contextmenu', withhold, { once: true }), true);
}
