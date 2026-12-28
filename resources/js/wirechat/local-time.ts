import { chosenFormats, dateFormat, timeFormat } from './date-format';
import { pageLanguage, timeZone } from './locale';

// A history morph often reuses the same nodes. Keep only the last value
// for each mounted node and let the browser reclaim it with the row.
function byElement<T>(format: (date: Date) => T) {
    const values = new WeakMap<HTMLElement, { iso: string; value: T }>();
    return (element: HTMLElement, iso: string) => {
        const cached = values.get(element);
        if (cached?.iso === iso) return cached.value;
        const value = format(new Date(iso));
        values.set(element, { iso, value });
        return value;
    };
}

function build(locale: string | undefined, timeZone: string, chosen: string) {
    const time = timeFormat({ hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }, timeZone);
    const calendar = new Intl.DateTimeFormat(locale, {
        calendar: 'gregory', numberingSystem: 'latn', timeZone, year: 'numeric', month: '2-digit', day: '2-digit',
    });
    // Use local Gregorian parts as a UTC day number. DST days can be 23 or 25 hours.
    const day = (date: Date) => {
        const parts = Object.fromEntries(calendar.formatToParts(date).map(({ type, value }) => [type, value]));
        return Date.UTC(Number(parts.year), Number(parts.month) - 1, Number(parts.day)) / 86400000;
    };

    return {
        locale,
        timeZone,
        chosen,
        time: byElement(time),
        date: byElement(date => ({ date, number: day(date) })),
        today: () => day(new Date()),
        weekday: new Intl.DateTimeFormat(locale, { timeZone, weekday: 'long' }),
        older: dateFormat({ day: '2-digit', month: '2-digit', year: 'numeric' }, timeZone),
    };
}

// All chat roots on this page read the same language and browser time zone.
let current: ReturnType<typeof build> | undefined;

export function localizeChatTimes(container: HTMLElement): boolean {
    if (!container || !window.Intl?.DateTimeFormat) return false;

    try {
        const zone = timeZone();
        if (!zone) return false;

        const locale = pageLanguage();
        const chosen = Object.values(chosenFormats()).join(' ');
        if (!current || current.locale !== locale || current.timeZone !== zone || current.chosen !== chosen) current = build(locale, zone, chosen);
        const formats = current;
        const todayDayNumber = formats.today();
        let previousDayNumber: number | null | undefined;

        for (const element of container.querySelectorAll<HTMLElement>('[data-wirechat-timestamp]')) {
            const iso = element.dataset.wirechatTimestamp;
            if (!iso) continue;
            const text = formats.time(element, iso);
            if (element.textContent !== text) element.textContent = text;
        }

        for (const element of container.querySelectorAll<HTMLElement>('[data-wirechat-local-date-separator]')) {
            // Undated imports share one separator and keep their original label.
            const iso = element.dataset.wirechatLocalDate;
            const local = iso ? formats.date(element, iso) : null;
            const dayNumber = local?.number ?? null;
            const isNewLocalDay = dayNumber !== previousDayNumber;
            const display = isNewLocalDay ? 'flex' : 'none';
            if (element.style.display !== display) element.style.display = display;

            if (isNewLocalDay && local) {
                const daysAgo = todayDayNumber - local.number;
                let label = container.dataset.messageToday;

                if (daysAgo === 1) {
                    label = container.dataset.messageYesterday;
                } else if (daysAgo !== 0) {
                    label = daysAgo > 1 && daysAgo <= 7
                        ? formats.weekday.format(local.date)
                        : formats.older(local.date);
                }

                if (label !== undefined && element.textContent !== label) element.textContent = label;
            }

            previousDayNumber = dayNumber;
        }

        return true;
    } catch {
        // Keep the server-rendered fallback visible when local date formatting is unavailable.
        return false;
    }
}
