import { component } from './alpine';

type ResultTab = 'people' | 'groups';

/** The tabs over the results of one search. Both lists are on the page, so switching sends no request. */
export function wirechatResultTabs() {
    return component()({
        tab: 'people' as ResultTab,
        show(tab: ResultTab) {
            this.tab = tab;
        },
        move(tab: ResultTab) {
            this.show(tab);
            this.$refs[tab + 'Tab']?.focus();
        },
        selected(tab: ResultTab) {
            return String(this.tab === tab);
        },
    });
}
