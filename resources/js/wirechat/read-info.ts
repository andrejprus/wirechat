import { component } from './alpine';
import { pageLanguage } from './locale';

interface Reader {
    name: string;
    avatar: string | null;
    at: string | null;
}

interface Wire {
    readInfo(token: string): Promise<{ group: boolean; readers: Reader[] }>;
}

const fill = (template: string, values: Record<string, string>) =>
    template.replace(/:(time|date|count)/g, (_, key: string) => values[key] ?? '');

// Lives only while the menu of one's own message is open, so every opening asks again.
export function wirechatReadInfo() {
    return component<Wire>()({
        line: '',
        list: [] as { name: string; avatar: string | null; time: string }[],
        expanded: false,

        init() {
            const token = this.$el.closest<HTMLElement>('[data-message-id]')?.dataset.messageToken;
            if (!token) return;
            const text = this.$el.dataset;
            const locale = pageLanguage();
            const time = (at: Date) => at.toLocaleTimeString(locale, { hour: '2-digit', minute: '2-digit', hourCycle: 'h23' });
            const date = (at: Date) => at.toLocaleDateString(locale, { day: 'numeric', month: 'short' });
            const day = (at: Date) => at.toDateString();
            const describe = (iso: string | null) => {
                if (!iso) return text.read ?? '';
                const at = new Date(iso);
                const yesterday = new Date();
                yesterday.setDate(yesterday.getDate() - 1);
                const template = day(at) === day(new Date()) ? text.today : day(at) === day(yesterday) ? text.yesterday : text.on;
                return fill(template ?? '', { time: time(at), date: date(at) });
            };
            void this.$wire.readInfo(token).then(({ group, readers }) => {
                if (!readers.length) return;
                if (!group) {
                    this.line = describe(readers[0]?.at ?? null);
                    return;
                }
                this.line = fill(text.seen ?? '', { count: String(readers.length) });
                this.list = readers.map((reader) => ({
                    name: reader.name,
                    avatar: reader.avatar,
                    time: reader.at ? date(new Date(reader.at)) + ', ' + time(new Date(reader.at)) : '',
                }));
            }, () => {
                // The failure has its own notice: the menu just has no line.
            });
        },
        toggle() {
            if (this.list.length) this.expanded = !this.expanded;
        },
    });
}
