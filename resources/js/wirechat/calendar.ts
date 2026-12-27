import { component } from './alpine';

interface Options {
    /** 'YYYY-MM' to show; without it the picked or the current month. */
    month?: string;
    picked?: string;
    /** The only days that can be chosen; without it every day within min and max. */
    days?: string[] | null;
    min?: string;
    max?: string;
}

export interface Cell {
    day: number;
    date: string;
    label: string;
    active: boolean;
}

const pad = (value: number) => String(value).padStart(2, '0');
const iso = (at: Date) => at.getFullYear() + '-' + pad(at.getMonth() + 1) + '-' + pad(at.getDate());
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
const language = () => document.documentElement.lang || undefined;
/** 0 for Sunday. */
function firstWeekday(): number {
    const tag = language() ?? navigator.language;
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
 * `wc-calendar-pick` and `wc-calendar-month`; the owner tells it what to show with sync().
 */
export function wirechatCalendar() {
    return component()({
        viewMonth: iso(new Date()).slice(0, 7),
        picked: '',
        allowed: null as string[] | null,
        min: '',
        max: '',
        /** The day the arrow keys are on. */
        cursor: iso(new Date()),
        choosingMonth: false,
        year: new Date().getFullYear(),

        sync(options: Options) {
            const month = options.month ?? (options.picked || iso(new Date())).slice(0, 7);
            this.viewMonth = month;
            this.picked = options.picked ?? '';
            this.allowed = options.days ?? null;
            this.min = options.min ?? '';
            this.max = options.max ?? '';
            const preferred = options.picked || iso(new Date());
            this.cursor = preferred.startsWith(month) ? preferred : month + '-01';
        },
        get title(): string {
            return parse(this.viewMonth).toLocaleDateString(language(), { month: 'long', year: 'numeric' });
        },
        get weekdays(): { short: string; long: string }[] {
            const first = firstWeekday();

            // 2023-01-01 was a Sunday.
            return Array.from({ length: 7 }, (_, index) => {
                const day = new Date(2023, 0, 1 + ((first + index) % 7));

                return { short: day.toLocaleDateString(language(), { weekday: 'narrow' }), long: day.toLocaleDateString(language(), { weekday: 'long' }) };
            });
        },
        get months(): { value: string; name: string }[] {
            return Array.from({ length: 12 }, (_, month) => ({
                value: this.year + '-' + pad(month + 1),
                name: new Date(this.year, month, 1).toLocaleDateString(language(), { month: 'short' }),
            }));
        },
        get cells(): (Cell | null)[] {
            const start = parse(this.viewMonth);
            const blanks = (start.getDay() - firstWeekday() + 7) % 7;
            const count = new Date(start.getFullYear(), start.getMonth() + 1, 0).getDate();

            return [
                ...Array<null>(blanks).fill(null),
                ...Array.from({ length: count }, (_, index) => {
                    const date = this.viewMonth + '-' + pad(index + 1);

                    return {
                        day: index + 1, date,
                        label: parse(date).toLocaleDateString(language(), { dateStyle: 'full' }),
                        active: this.enabled(date),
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
        toggleMonths() {
            this.choosingMonth = !this.choosingMonth;
            this.year = parse(this.viewMonth).getFullYear();
        },
        chooseMonth(month: string) {
            this.choosingMonth = false;
            this.show(month);
        },
        pick(date?: string) {
            if (!date || !this.enabled(date)) return;
            this.cursor = this.picked = date;
            this.$dispatch('wc-calendar-pick', { date });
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
