import { inject, type InjectionKey } from 'vue';

export type Strings = Readonly<Record<string, string>>;

/** The words of a screen, translated by the server and provided when the screen is mounted. */
export const stringsKey: InjectionKey<Strings> = Symbol('wirechat.strings');

/** Looks a word up and fills in its placeholders, ":name" as on the server. */
export function useStrings(): (key: string, replace?: Readonly<Record<string, string | number>>) => string {
    const strings = inject(stringsKey, {});

    return (key, replace = {}) => Object.entries(replace)
        // ":count" before ":c": a short name must not eat the start of a long one.
        .sort(([first], [second]) => second.length - first.length)
        // A function, so that "$" in a value is not read as a pattern.
        .reduce((text, [name, value]) => text.replaceAll(`:${name}`, () => String(value)), strings[key] ?? '');
}
