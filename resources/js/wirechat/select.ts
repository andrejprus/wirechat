/**
 * <wc-picker> draws a native select as the product's own dropdown. The select keeps the value and
 * gets "input" and "change" events, so whatever is bound to it works unchanged. Without the
 * popover API the element stays undefined and the native select is shown.
 */

import { followViewport, makeRoom, placePanel } from './place';

/** Longer lists can be searched. */
const SEARCH_FROM = 13;

/** A choice that starts with a flag or an emoji brings its own picture, after the dashes of its depth. */
const PICTURED = /^[\s—]*[\p{Extended_Pictographic}\p{Regional_Indicator}]/u;

const fold = (text: string) => text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase()
    // A flag or another picture in front of a name is not typed.
    .replace(/^[^\p{L}\p{N}]+/u, '');

/** What a template holds: the HTML parser files it under "content", Vue appends it to the element itself. */
const held = (template: HTMLTemplateElement): ParentNode => template.content.hasChildNodes() ? template.content : template;
const copies = (template: HTMLTemplateElement) => Array.from(held(template).childNodes, node => node.cloneNode(true));
const firstCopy = (template: HTMLTemplateElement) => held(template).firstElementChild!.cloneNode(true) as HTMLElement;

/** Calls back after a script writes a property that changes no markup, as x-model does. */
function watch(target: object, proto: object, property: string, changed: () => void) {
    if (Object.hasOwn(target, property)) return;
    const own = Object.getOwnPropertyDescriptor(proto, property);
    if (!own?.get || !own.set) return;
    Object.defineProperty(target, property, {
        configurable: true,
        get: own.get,
        set(value: unknown) {
            own.set!.call(this, value);
            changed();
        },
    });
}

function define() {
    let count = 0;

    class Picker extends HTMLElement {
        private select!: HTMLSelectElement;
        private trigger!: HTMLButtonElement;
        private list!: HTMLElement;
        private search!: HTMLInputElement;
        private observer?: MutationObserver;
        private queued = false;
        private typed = { text: '', time: 0 };
        private unfollow?: (() => void) | undefined;

        connectedCallback() {
            // Met while the page is still being read, the element has no parts yet.
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', () => {
                    if (this.isConnected) this.connectedCallback();
                }, { once: true });
                return;
            }

            const select = this.querySelector(':scope > select');
            const trigger = this.querySelector<HTMLButtonElement>('[data-wc-picker-trigger]');
            const list = this.querySelector<HTMLElement>('[data-wc-picker-list]');
            const search = this.querySelector<HTMLInputElement>('[data-wc-picker-search]');
            if (!(select instanceof HTMLSelectElement) || !trigger || !list || !search) return;

            if (this.select !== select) {
                this.select = select;
                this.trigger = trigger;
                this.list = list;
                this.search = search;
                list.id ||= 'wc-picker-' + ++count;
                trigger.popoverTargetElement = list;
                trigger.setAttribute('aria-controls', list.id);
                trigger.addEventListener('keydown', event => this.triggerKey(event));
                list.addEventListener('keydown', event => this.listKey(event));
                list.addEventListener('click', event => this.pick(event));
                list.addEventListener('beforetoggle', event => this.opening(event as ToggleEvent));
                list.addEventListener('toggle', event => this.opened(event as ToggleEvent));
                // The search is not a value of the page around it.
                search.addEventListener('change', event => event.stopPropagation());
                search.addEventListener('input', event => {
                    event.stopPropagation();
                    this.filter();
                });
                select.addEventListener('change', () => this.queue());
                select.addEventListener('focus', () => this.trigger.focus());
                select.addEventListener('invalid', event => {
                    event.preventDefault();
                    this.trigger.setAttribute('aria-invalid', 'true');
                    this.trigger.focus();
                });
                select.form?.addEventListener('reset', () => setTimeout(() => this.queue()));
                watch(select, HTMLSelectElement.prototype, 'value', () => this.queue());
                watch(select, HTMLSelectElement.prototype, 'selectedIndex', () => this.queue());
            }

            this.observer = new MutationObserver(() => this.queue());
            this.observer.observe(select, { subtree: true, childList: true, attributes: true, characterData: true });
            this.refresh();
        }

        disconnectedCallback() {
            this.observer?.disconnect();
            // Removing closes the list without "beforetoggle". A list still open was only moved.
            if (!this.list?.matches(':popover-open')) this.unfollow?.();
        }

        private queue() {
            if (this.queued) return;
            this.queued = true;
            queueMicrotask(() => {
                this.queued = false;
                this.refresh();
            });
        }

        private refresh() {
            const select = this.select;
            // Set only what differs: every write is seen by the observer again.
            if (select.getAttribute('tabindex') !== '-1') select.setAttribute('tabindex', '-1');
            if (select.getAttribute('aria-hidden') !== 'true') select.setAttribute('aria-hidden', 'true');
            for (const option of select.options) watch(option, HTMLOptionElement.prototype, 'selected', () => this.queue());

            const chosen = select.selectedOptions[0];
            const text = chosen?.label.trim() || '—';
            const value = this.trigger.querySelector<HTMLElement>('[data-wc-picker-value]')!;
            value.textContent = text;
            value.lang = chosen?.lang ?? '';
            this.trigger.querySelector('[data-wc-picker-chosen]')!.replaceChildren(...this.picture(chosen));
            this.trigger.disabled = select.matches(':disabled');
            if (chosen?.value) this.trigger.removeAttribute('aria-invalid');

            const label = select.labels?.[0]?.cloneNode(true) as HTMLElement | undefined;
            label?.querySelectorAll('wc-picker').forEach(picker => picker.remove());
            const name = select.getAttribute('aria-label') ?? label?.textContent?.trim() ?? '';
            this.trigger.setAttribute('aria-label', name ? `${name}: ${text}` : text);
            this.list.querySelector('[data-wc-picker-options]')!.setAttribute('aria-label', name || text);

            if (this.list.matches(':popover-open')) {
                if (this.trigger.disabled) this.list.hidePopover();
                else this.render();
            }
        }

        private picture(option: HTMLOptionElement | undefined): Node[] {
            if (option && PICTURED.test(option.label)) return [];
            const own = [...this.querySelectorAll<HTMLTemplateElement>(':scope > template[data-wc-picker-icon]')]
                .find(icon => icon.dataset.wcPickerIcon === option?.value);
            const template = own ?? this.querySelector<HTMLTemplateElement>(':scope > template[data-wc-picker-fallback]');

            return template ? copies(template) : [];
        }

        private render() {
            const option = this.querySelector<HTMLTemplateElement>('template[data-wc-picker-option]')!;
            const group = this.querySelector<HTMLTemplateElement>('template[data-wc-picker-group]')!;
            const box = this.list.querySelector('[data-wc-picker-options]')!;
            const focused = box.contains(document.activeElement) ? (document.activeElement as HTMLElement).dataset.index : undefined;
            let heading: HTMLOptGroupElement | null = null;
            const rows: Node[] = [];

            for (const native of this.select.options) {
                if (native.hidden) continue;
                const parent = native.parentElement instanceof HTMLOptGroupElement ? native.parentElement : null;
                if (parent && parent !== heading) {
                    const title = firstCopy(group);
                    title.textContent = parent.label;
                    const key = parent.dataset.wcPickerKey;
                    const own = key ? [...this.querySelectorAll<HTMLTemplateElement>(':scope > template[data-wc-picker-heading]')]
                        .find(icon => icon.dataset.wcPickerHeading === key) : undefined;
                    if (own) title.prepend(...copies(own));
                    rows.push(title);
                }
                heading = parent;
                const row = firstCopy(option);
                row.dataset.index = String(native.index);
                row.setAttribute('aria-selected', String(native.selected));
                if (native.disabled || parent?.disabled) row.setAttribute('aria-disabled', 'true');
                const label = row.querySelector<HTMLElement>('[data-wc-picker-label]')!;
                label.textContent = native.label.trim() || '—';
                label.lang = native.lang;
                if (native.hasAttribute('translate')) label.setAttribute('translate', native.getAttribute('translate')!);
                row.querySelector('[data-wc-picker-check]')!.classList.toggle('invisible', !native.selected);
                row.prepend(...this.picture(native));
                rows.push(row);
            }

            box.replaceChildren(...rows);
            this.search.hidden = this.select.options.length < SEARCH_FROM;
            this.filter();
            if (focused !== undefined) box.querySelector<HTMLElement>(`[data-index="${focused}"]`)?.focus();
        }

        private filter() {
            const term = fold(this.search.value);
            let shown = 0;
            for (const row of this.list.querySelectorAll<HTMLElement>('[role="option"]')) {
                row.hidden = term !== '' && !fold(row.textContent?.trim() ?? '').includes(term);
                if (!row.hidden) shown++;
            }
            for (const title of this.list.querySelectorAll<HTMLElement>('[role="presentation"]')) title.hidden = term !== '';
            this.list.querySelector<HTMLElement>('[data-wc-picker-empty]')!.hidden = shown > 0;
        }

        private opening(event: ToggleEvent) {
            const open = event.newState === 'open';
            this.trigger.setAttribute('aria-expanded', String(open));
            if (!open) return;
            this.search.value = '';
            this.render();
            makeRoom(this.trigger, this.wanted());
            this.place();
        }

        private opened(event: ToggleEvent) {
            if (event.newState !== 'open') return;
            this.unfollow?.();
            const stop = followViewport(() => this.place(), this.trigger, this.wanted());
            const release = (closing: Event) => {
                if ((closing as ToggleEvent).newState === 'closed') this.unfollow?.();
            };
            this.unfollow = () => {
                stop();
                this.list.removeEventListener('beforetoggle', release);
                this.unfollow = undefined;
            };
            this.list.addEventListener('beforetoggle', release);
            this.place();
            const row = this.list.querySelector<HTMLElement>('[aria-selected="true"]') ?? this.rows()[0];
            row?.scrollIntoView({ block: 'nearest' });
            // A phone's keyboard would cover the list, so the search waits for a tap there.
            if (!this.search.hidden && matchMedia('(pointer: fine)').matches) this.search.focus({ preventScroll: true });
            else row?.focus({ preventScroll: true });
        }

        /** Hangs the list from the trigger, on the side with room. It is in the top layer, so nothing clips it. */
        private place() {
            const at = this.trigger.getBoundingClientRect();
            const width = Math.min(Math.max(at.width, 192), window.innerWidth - 16);
            const attached = Math.abs(width - at.width) < 1;
            const side = placePanel(this.list, this.trigger, width, this.wanted(), attached ? 0 : 4);

            this.list.toggleAttribute('data-wc-attached', attached);
            if (attached) this.dataset.wcSide = side;
            else delete this.dataset.wcSide;
            this.trigger.toggleAttribute('data-wc-joined', attached);
        }

        private wanted() {
            return Math.min(this.select.options.length * 40 + 60, 360);
        }

        private rows() {
            return [...this.list.querySelectorAll<HTMLElement>('[role="option"]:not([hidden])')];
        }

        private close() {
            this.list.hidePopover();
            this.trigger.focus();
        }

        private pick(event: Event) {
            // A menu or a form around the picker must not take this for its own click.
            event.stopPropagation();
            const row = (event.target as Element).closest<HTMLElement>('[role="option"]');
            if (!row || row.getAttribute('aria-disabled') === 'true') return;
            const index = Number(row.dataset.index);
            const changed = index !== this.select.selectedIndex;
            this.close();
            if (!changed) return;
            this.select.selectedIndex = index;
            this.select.dispatchEvent(new Event('input', { bubbles: true }));
            this.select.dispatchEvent(new Event('change', { bubbles: true }));
        }

        private triggerKey(event: KeyboardEvent) {
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                event.stopPropagation();
                if (!this.list.matches(':popover-open')) this.list.showPopover();
            } else if (event.key === 'Escape' && this.list.matches(':popover-open')) {
                event.preventDefault();
                event.stopPropagation();
                this.close();
            }
        }

        private listKey(event: KeyboardEvent) {
            // Autofill and some keyboards send a keydown that names no key.
            if (event.isComposing || !event.key) return;
            if (event.key === 'Tab') {
                this.close();
                return;
            }
            const rows = this.rows();
            const current = rows.indexOf(document.activeElement as HTMLElement);
            const searching = document.activeElement === this.search;
            let next: HTMLElement | undefined;

            if (event.key === 'Escape') this.close();
            else if (event.key === 'ArrowDown') next = rows[(current + 1) % rows.length];
            else if (event.key === 'ArrowUp') next = rows[current <= 0 ? rows.length - 1 : current - 1];
            else if (event.key === 'Home' && !searching) next = rows[0];
            else if (event.key === 'End' && !searching) next = rows.at(-1);
            else if (event.key === 'Enter' && searching) rows[0]?.click();
            else if (!searching && event.key.length === 1 && event.key !== ' ' && !event.ctrlKey && !event.metaKey && !event.altKey) {
                const text = (event.timeStamp - this.typed.time < 800 ? this.typed.text : '') + fold(event.key);
                this.typed = { text, time: event.timeStamp };
                const from = text.length > 1 ? current : current + 1;
                next = [...rows.slice(from), ...rows.slice(0, from)].find(row => fold(row.textContent?.trim() ?? '').startsWith(text));
            } else {
                // Keys of the search field stay in it; Enter and Space press the focused choice.
                event.stopPropagation();
                return;
            }

            event.preventDefault();
            event.stopPropagation();
            next?.focus();
        }
    }

    customElements.define('wc-picker', Picker);
}

if (typeof window !== 'undefined' && 'HTMLElement' in window && 'popover' in HTMLElement.prototype && !customElements.get('wc-picker')) define();
