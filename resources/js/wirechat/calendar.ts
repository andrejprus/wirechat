import { dateFormat } from './date-format';
import { component } from './alpine';
import { pageLanguage } from './locale';

interface Options {
    /** 'YYYY-MM' to show; without it the month follows the picked day. */
    month?: string;
    picked?: string;
    /** A period: both ends are chosen with two taps. */
    range?: boolean;
    since?: string;
    until?: string;
    /** Days that get a mark. */
    marked?: string[] | null;
    /** The only days that can be chosen; without it every day within min and max. */
    days?: string[] | null;
    min?: string;
    max?: string;
    /** The first month the year list offers. */
    first?: string | null;
}

export interface Cell {
    day: number;
    date: string;
    label: string;
    active: boolean;
    marked: boolean;
    chosen: boolean;
    between: boolean;
}

const pad = (value: number) => String(value).padStart(2, '0');
export const iso = (at: Date) => at.getFullYear() + '-' + pad(at.getMonth() + 1) + '-' + pad(at.getDate());
const parse = (date: string) => {
    const [year, month, day] = date.split('-').map(Number);

    return new Date(year!, month! - 1, day ?? 1);
};
/** The same day in another month, or that month's last one. */
const shiftMonth = (date: string, delta: number) => {
    const at = parse(date);
    const last = new Date(at.getFullYear(), at.getMonth() + delta + 1, 0);

    return iso(new Date(last.getFullYear(), last.getMonth(), Math.min(at.getDate(), last.getDate())));
};
/** 0 for Sunday. */
function firstWeekday(): number {
    const tag = pageLanguage() ?? navigator.language;
    try {
        const locale = new Intl.Locale(tag) as Intl.Locale & { weekInfo?: { firstDay: number }; getWeekInfo?: () => { firstDay: number } };
        const info = locale.getWeekInfo?.() ?? locale.weekInfo;
        if (info) return info.firstDay % 7;
    } catch {
        // An unknown tag: the list below decides.
    }

    return /^(en|ja|hi|pt|zh|ko)\b/.test(tag) ? 0 : 1;
}

/**
 * The chat's own month calendar. It tells its owner what happens with
 * `wc-calendar-pick`, `wc-calendar-range` and `wc-calendar-month`; the owner
 * tells it what to show with sync().
 */
export function wirechatCalendar() {
    // The owner's x-effect runs inside this scope: no property here may share a
    // name with what an owner passes to sync(), such as since, month or marked.
    return component()({
        viewMonth: iso(new Date()).slice(0, 7),
        picked: '',
        ranged: false,
        spanStart: '',
        spanEnd: '',
        /** The first tap of a period that waits for the second. */
        anchor: '',
        dots: null as string[] | null,
        allowed: null as string[] | null,
        min: '',
        max: '',
        earliest: '',
        /** The day the arrow keys are on. */
        cursor: iso(new Date()),
        chosen: '',

        sync(options: Options) {
            const chosen = (options.picked || options.since || '').slice(0, 7);
            // Only a new choice or an explicit month moves the view.
            const month = options.month ?? (chosen !== this.chosen && chosen ? chosen : this.viewMonth);
            this.chosen = chosen;
            this.viewMonth = month;
            this.picked = options.picked ?? '';
            this.ranged = options.range ?? false;
            // A first tap waits until the owner's period changes, not until the next sync.
            if (!this.ranged || (options.since ?? '') !== this.spanStart || (options.until ?? '') !== this.spanEnd) this.anchor = '';
            this.spanStart = options.since ?? '';
            this.spanEnd = options.until ?? '';
            this.dots = options.marked ?? null;
            this.allowed = options.days ?? null;
            this.min = options.min ?? '';
            this.max = options.max ?? '';
            this.earliest = options.first ?? '';
            if (!this.cursor.startsWith(month)) {
                const preferred = options.picked || options.since || iso(new Date());
                this.cursor = preferred.startsWith(month) ? preferred : month + '-01';
            }
        },
        get title(): string {
            return parse(this.viewMonth).toLocaleDateString(pageLanguage(), { month: 'long', year: 'numeric' });
        },
        get weekdays(): { short: string; long: string }[] {
            const first = firstWeekday();

            // 2023-01-01 was a Sunday.
            const short = new Intl.DateTimeFormat(pageLanguage(), { weekday: 'narrow' });
            const long = new Intl.DateTimeFormat(pageLanguage(), { weekday: 'long' });

            return Array.from({ length: 7 }, (_, index) => {
                const day = new Date(2023, 0, 1 + ((first + index) % 7));

                return { short: short.format(day), long: long.format(day) };
            });
        },
        get selectedMonth(): string {
            return this.viewMonth.slice(5);
        },
        get selectedYear(): string {
            return this.viewMonth.slice(0, 4);
        },
        get months(): { value: string; name: string }[] {
            const name = new Intl.DateTimeFormat(pageLanguage(), { month: 'long' });

            return Array.from({ length: 12 }, (_, month) => ({ value: pad(month + 1), name: name.format(new Date(2023, month, 1)) }));
        },
        get years(): string[] {
            const shown = Number(this.selectedYear);
            const now = Number((this.max || iso(new Date())).slice(0, 4));
            const from = Math.min(shown, this.earliest ? Number(this.earliest.slice(0, 4)) : now - 10);
            const to = Math.max(shown, now);

            return Array.from({ length: to - from + 1 }, (_, index) => String(to - index));
        },
        get latest(): boolean {
            return !!this.max && this.viewMonth >= this.max.slice(0, 7);
        },
        get cells(): (Cell | null)[] {
            const start = parse(this.viewMonth);
            const blanks = (start.getDay() - firstWeekday() + 7) % 7;
            const count = new Date(start.getFullYear(), start.getMonth() + 1, 0).getDate();
            const marked = new Set(this.dots ?? []);
            const since = this.ranged ? this.anchor || this.spanStart : this.picked;
            const until = this.ranged ? (this.anchor ? '' : this.spanEnd) : '';
            // One formatter for the whole month, not one for each day.
            const full = dateFormat({ dateStyle: 'full' });

            return [
                ...Array<null>(blanks).fill(null),
                ...Array.from({ length: count }, (_, index) => {
                    const date = this.viewMonth + '-' + pad(index + 1);

                    return {
                        day: index + 1, date,
                        label: full(parse(date)),
                        active: this.enabled(date),
                        marked: marked.has(date),
                        chosen: date === since || date === until,
                        between: !!until && date > since && date < until,
                    };
                }),
            ];
        },
        enabled(date: string): boolean {
            if ((this.min && date < this.min) || (this.max && date > this.max)) return false;

            return this.allowed === null || this.allowed.includes(date);
        },
        isToday(date?: string): boolean {
            return date === iso(new Date());
        },
        show(month: string) {
            if (month === this.viewMonth) return;
            this.viewMonth = month;
            if (!this.cursor.startsWith(month)) this.cursor = month + '-01';
            this.$dispatch('wc-calendar-month', { month });
        },
        turn(delta: number) {
            this.show(shiftMonth(this.viewMonth + '-01', delta).slice(0, 7));
        },
        chooseMonth(month: string) {
            this.show(this.selectedYear + '-' + month);
        },
        chooseYear(year: string) {
            const month = year + '-' + this.selectedMonth;
            this.show(this.max && month > this.max.slice(0, 7) ? this.max.slice(0, 7) : month);
        },
        pick(date?: string) {
            if (!date || !this.enabled(date)) return;
            this.cursor = date;
            if (!this.ranged) {
                this.picked = date;
                this.$dispatch('wc-calendar-pick', { date });

                return;
            }
            if (!this.anchor) {
                this.anchor = date;

                return;
            }
            const [since, until] = [this.anchor, date].sort() as [string, string];
            this.anchor = '';
            this.spanStart = since;
            this.spanEnd = until;
            this.$dispatch('wc-calendar-range', { since, until });
        },
        key(event: KeyboardEvent) {
            const column = (parse(this.cursor).getDay() - firstWeekday() + 7) % 7;
            const steps: Record<string, number> = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7, Home: -column, End: 6 - column };
            let next: string;
            if (event.key in steps) {
                const rtl = document.documentElement.dir === 'rtl' && (event.key === 'ArrowLeft' || event.key === 'ArrowRight');
                const at = parse(this.cursor);
                at.setDate(at.getDate() + steps[event.key]! * (rtl ? -1 : 1));
                next = iso(at);
            } else if (event.key === 'PageUp' || event.key === 'PageDown') {
                next = shiftMonth(this.cursor, (event.key === 'PageUp' ? -1 : 1) * (event.shiftKey ? 12 : 1));
            } else {
                return;
            }
            event.preventDefault();
            this.cursor = next;
            this.show(next.slice(0, 7));
            this.cursor = next;
            this.$nextTick(() => this.$root.querySelector<HTMLElement>(`[data-date="${next}"]`)?.focus());
        },
    });
}
