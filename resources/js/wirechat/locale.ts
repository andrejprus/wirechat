/** The language of the page; without one the browser's own applies. */
export const pageLanguage = () => document.documentElement.lang || undefined;

export const timeZone = () => Intl.DateTimeFormat().resolvedOptions().timeZone;
