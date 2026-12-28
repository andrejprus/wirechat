import { pageLanguage } from './locale';

// The reader's choice of date and time format, printed by @wirechatAssets.
// The server's half is app/Support/DateFormatter.php.
type Options = Intl.DateTimeFormatOptions;
type Format = (at: Date) => string;

export function chosenFormats() {
    const source = document.querySelector<HTMLElement>('[data-wirechat-formats]');
    return { date: source?.dataset.date ?? 'auto', time: source?.dataset.time ?? 'auto' };
}

/** `auto` says how this place writes a time without a choice. */
export function timeFormat(auto: Options, timeZone?: string): Format {
    const { time } = chosenFormats();
    const options: Options = time === 'h24' ? { hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }
        : time === 'h12' ? { hour: 'numeric', minute: '2-digit', hourCycle: 'h12' }
            : auto;
    const format = new Intl.DateTimeFormat(pageLanguage(), { ...options, timeZone });
    return at => format.format(at);
}

/** `auto` says how this place writes a date without a choice. */
export function dateFormat(auto: Options, timeZone?: string): Format {
    const { date } = chosenFormats();
    const locale = pageLanguage();

    if (date === 'auto') {
        const format = new Intl.DateTimeFormat(locale, { ...auto, timeZone });
        return at => format.format(at);
    }

    if (date === 'long') {
        // English alone would put the month first.
        const format = new Intl.DateTimeFormat(locale?.startsWith('en') ? 'en-GB' : locale, { day: 'numeric', month: 'long', year: 'numeric', timeZone });
        return at => format.format(at);
    }

    const numbers = new Intl.DateTimeFormat('en-US', {
        calendar: 'gregory', numberingSystem: 'latn', year: 'numeric', month: '2-digit', day: '2-digit', timeZone,
    });
    return at => {
        const { year, month, day } = Object.fromEntries(numbers.formatToParts(at).map(part => [part.type, part.value]));
        if (date === 'dmy_dots') return `${day}.${month}.${year}`;
        if (date === 'dmy_slashes') return `${day}/${month}/${year}`;
        if (date === 'mdy_slashes') return `${month}/${day}/${year}`;
        return `${year}-${month}-${day}`;
    };
}

export function dateTimeFormat(auto: { dateStyle: 'short' | 'medium'; timeStyle: 'short' }): Format {
    const chosen = chosenFormats();

    if (chosen.date === 'auto' && chosen.time === 'auto') {
        const format = new Intl.DateTimeFormat(pageLanguage(), auto);
        return at => format.format(at);
    }

    const date = dateFormat({ dateStyle: auto.dateStyle });
    const time = timeFormat({ timeStyle: auto.timeStyle });
    return at => date(at) + ' ' + time(at);
}
