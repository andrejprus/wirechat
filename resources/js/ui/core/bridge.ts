/*
 * Events between the Vue screens and the Livewire ones. Both sides speak window events of one name,
 * and a dispatch of Livewire reaches the listeners of its components as well.
 */

/** With `to`, only the Livewire components of that name hear it, as with ->to() on the server. */
export function emit(name: string, detail: object = {}, to?: string) {
    const livewire = window.Livewire;

    if (!livewire) window.dispatchEvent(new CustomEvent(name, { detail }));
    else if (to) livewire.dispatchTo(to, name, detail);
    else livewire.dispatch(name, detail);
}

/** Returns the way to stop listening. */
export function on<Detail>(name: string, listener: (detail: Detail) => void): () => void {
    const heard = (event: Event) => listener((event as CustomEvent<Detail>).detail);
    window.addEventListener(name, heard);

    return () => window.removeEventListener(name, heard);
}
