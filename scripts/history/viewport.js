// Test-only Alpine controller for the immutable, generated group in browser.mjs.
// Every row comes from the authenticated Blade response. Keep only the markup
// and measurements for the current authorized window, never detached row trees.
(() => {
    const owners = new WeakMap();
    const instances = new WeakMap();
    const element = height => {
        const node = document.createElement('div');
        node.style.height = height + 'px';
        node.setAttribute('aria-hidden', 'true');
        return node;
    };

    class Viewport {
        keys = [];
        html = new Map();
        mounted = new Map();
        heights = new Map();
        before = element(1);
        after = element(1);
        top = element(0);
        bottom = element(0);
        average = 70;
        velocity = 0;
        lastScroll = 0;
        loads = 0;

        constructor(el, component) {
            this.el = el;
            this.component = component;
            this.budget = window.historyBudget;
            this.resize = new ResizeObserver(changes => {
                if (!el.clientWidth || !el.clientHeight) return;
                if (!el.study) {
                    // Widgets mount while hidden. Wait for the first layout
                    // before choosing a range or arming the edge sentinels.
                    this.width = el.clientWidth;
                    this.draw({ end: true });
                    this.edges.observe(this.before);
                    this.edges.observe(this.after);
                    el.study = this;
                    return;
                }
                const reflow = this.width !== el.clientWidth;
                if (!reflow && !changes.some(({ target, borderBoxSize }) =>
                    target !== el && this.heights.get(target.dataset.key) !== borderBoxSize[0].blockSize)) return;
                cancelAnimationFrame(this.frame);
                this.frame = requestAnimationFrame(() => {
                    // The observer runs after layout. The last stable anchor
                    // predates the image load, font swap or width change.
                    if (this.width !== el.clientWidth) this.heights.clear();
                    this.width = el.clientWidth;
                    this.draw(this.anchor, true);
                });
            });
            this.edges = new IntersectionObserver(entries => {
                for (const entry of entries) {
                    if (entry.isIntersecting) this.page(entry.target === this.before);
                }
            }, { root: el });

            this.receive(el);
            el.replaceChildren(this.before, this.top, this.bottom, this.after);
            el.style.cssText += ';display:block;overflow-y:auto;overflow-anchor:none;padding-block:0';
            el.addEventListener('scroll', this.scroll, { passive: true });
            component.el.addEventListener('scroll-to-message', this.jump);
            this.resize.observe(el);
        }

        receive(source) {
            const anchor = this.capture();
            const keys = Object.values(this.component.canonical.loadedMessages).flat().map(String);
            const incoming = [...source.querySelectorAll('[data-message-id]')];
            const keep = new Set(keys);
            const update = new Set([keys[0], keys.at(-1), this.keys[0], this.keys.at(-1)]);
            for (const id of this.keys) {
                if (!keep.has(id)) {
                    this.html.delete(id);
                    this.heights.delete(id);
                }
            }
            for (const row of incoming) {
                const id = row.dataset.messageId;
                // The two extra neighbors provide context only. Encrypted
                // action tokens change on every render, even on identical rows.
                if (this.html.has(id) && !update.has(id)) continue;
                const date = row.previousElementSibling;
                if (!keep.has(id) || !date?.hasAttribute('data-wirechat-local-date-separator')) {
                    throw Error('Unexpected history row');
                }
                this.html.set(id, date.outerHTML + row.outerHTML);
                this.unmount(id);
            }
            if (keys.some(key => !this.html.has(key))) throw Error('Missing history row');
            this.keys = keys;
            this.delivered = incoming.length;
            if (source !== this.el && this.el.study) this.draw(anchor);
        }

        unmount(id) {
            const node = this.mounted.get(id);
            if (!node) return;
            this.resize.unobserve(node);
            node.remove();
            this.mounted.delete(id);
        }

        // Prefix sums are cheap at these window sizes. No virtual coordinates
        // or per-message height cache extend past the two server cursors.
        offsets() {
            const positions = [1];
            for (const id of this.keys) positions.push(positions.at(-1) + (this.heights.get(id) ?? this.average));
            return positions;
        }

        capture() {
            const top = this.el.getBoundingClientRect().top;
            for (const row of this.el.querySelectorAll('[data-key] > [data-message-id]')) {
                const rect = row.getBoundingClientRect();
                if (rect.bottom >= top + 1 && rect.top < top + this.el.clientHeight) {
                    return { id: row.dataset.messageId, offset: rect.top - top };
                }
            }
            return null;
        }

        range(first, visible) {
            let cap = this.budget;
            const adaptive = typeof cap === 'string';
            if (cap === 'adaptive') {
                // Add about 100 ms of travel ahead when scrolling quickly.
                const extra = Math.ceil(Math.abs(this.velocity) * 100 / this.average);
                cap = Math.min(50, Math.max(30, 2 * visible + extra));
            } else if (cap === 'band') {
                // Allocate two screenfuls in steps of ten. Hysteresis keeps
                // one unusually tall message from remounting an entire band.
                const target = 2 * this.el.clientHeight / this.average;
                if (!this.capacity || target > this.capacity + 2 || target < this.capacity - 12) {
                    this.capacity = Math.min(50, Math.max(30, 10 * Math.ceil(target / 10)));
                }
                cap = this.capacity;
            }
            const count = Math.min(this.keys.length, Math.max(visible, cap));
            const spare = count - visible;
            const behind = adaptive && Math.abs(this.velocity) > 1 ? (this.velocity > 0 ? 0.3 : 0.7) : 0.5;
            const start = Math.max(0, Math.min(first - Math.round(spare * behind), this.keys.length - count));
            const old = this.keys.indexOf(this.top.nextElementSibling?.dataset.key);
            if (old >= 0 && this.mounted.size === count && old + count <= this.keys.length &&
                old + 3 <= first && first + visible + 3 <= old + count) return [old, count];
            return [start, count];
        }

        draw(anchor = null, keepResizeOffset = false) {
            const { el, keys } = this;
            if (!keys.length || !el.isConnected) return;
            const positions = this.offsets();
            const index = y => Math.max(0, positions.findLastIndex(value => value <= y));
            const anchored = keys.indexOf(anchor?.id);
            const y = anchor?.start ? 0 : anchor?.end ? positions.at(-1) - el.clientHeight
                : anchored >= 0 ? positions[anchored] - anchor.offset : el.scrollTop;
            const first = Math.min(keys.length - 1, index(y));
            const visible = Math.min(keys.length, index(y + el.clientHeight) + 1) - first;
            const [start, count] = this.range(first, visible);
            const band = keys.slice(start, start + count);
            const wanted = new Set(band);
            for (const key of this.mounted.keys()) if (!wanted.has(key)) this.unmount(key);

            let next = this.bottom;
            for (let i = band.length - 1; i >= 0; i--) {
                const id = band[i];
                let node = this.mounted.get(id);
                if (!node) {
                    node = document.createElement('div');
                    node.style.cssText = 'display:flow-root;padding-block:2px';
                    node.dataset.key = id;
                    node.innerHTML = this.html.get(id);
                    el.insertBefore(node, next);
                    this.mounted.set(id, node);
                    this.resize.observe(node, { box: 'border-box' });
                }
                next = node;
            }
            for (const [id, node] of this.mounted) this.heights.set(id, node.getBoundingClientRect().height);
            this.average = [...this.heights.values()].reduce((a, b) => a + b, 0) / this.heights.size || 70;
            const offsets = this.offsets();
            this.top.style.height = offsets[start] - 1 + 'px';
            this.bottom.style.height = offsets.at(-1) - offsets[start + count] + 'px';
            const row = this.mounted.get(anchor?.id)?.lastElementChild;
            if (anchor?.start) el.scrollTop = 0;
            else if (anchor?.end) el.scrollTop = el.scrollHeight;
            else if (row) el.scrollTop += row.getBoundingClientRect().top - el.getBoundingClientRect().top - anchor.offset;
            else el.scrollTop = offsets[first] + y - positions[first];
            this.position = el.scrollTop;
            // Some engines round scrollTop to whole pixels. Retain the
            // original fractional target across consecutive resize events.
            if (!keepResizeOffset || !row || this.position === 0 || this.position + el.clientHeight >= el.scrollHeight) {
                this.anchor = this.capture();
            }
        }

        scroll = () => {
            const distance = this.el.scrollTop - this.position;
            if (!distance) return;
            const now = performance.now();
            this.velocity = distance / Math.max(16, now - this.lastScroll);
            this.lastScroll = now;
            const end = this.el.scrollHeight - this.el.clientHeight - this.el.scrollTop <= 1;
            this.draw(this.el.scrollTop <= 1 ? { start: true } : end ? { end: true } : this.capture());
        };

        async page(older) {
            const { el, component } = this;
            if (!el.study || this.loading || !component.canonical[older ? 'canLoadOlder' : 'canLoadNewer']) return;
            // loadNewer can mark the chat read. Never prefetch the unseen tail.
            if (older ? el.scrollTop > 1 : el.scrollHeight - el.scrollTop - el.clientHeight > 1) return;
            this.loading = true;
            this.loads++;
            try {
                await component.$wire[older ? 'loadOlder' : 'loadNewer']();
            } finally {
                this.loading = false;
            }
        }

        jump = event => {
            const id = String(event.detail.id);
            cancelAnimationFrame(this.jumpFrame);
            this.jumpFrame = requestAnimationFrame(() => {
                if (!this.keys.includes(id)) return;
                this.draw({ id, offset: this.el.clientHeight / 2 });
                const height = this.mounted.get(id).lastElementChild.getBoundingClientRect().height;
                this.draw({ id, offset: (this.el.clientHeight - height) / 2 });
            });
        };

        destroy() {
            cancelAnimationFrame(this.jumpFrame);
            cancelAnimationFrame(this.frame);
            this.resize.disconnect();
            this.edges.disconnect();
            this.el.removeEventListener('scroll', this.scroll);
            this.component.el.removeEventListener('scroll-to-message', this.jump);
            instances.delete(this.el);
            delete this.el.study;
        }
    }

    document.addEventListener('livewire:init', () => {
        Alpine.data('studyViewport', () => ({
            init() {
                const el = this.$el;
                if (instances.has(el)) return;
                instances.set(el, new Viewport(el, owners.get(el)));
            },
            destroy() {
                instances.get(this.$el)?.destroy();
            },
        }));
        Livewire.hook('component.init', ({ component }) => {
            if (component.name !== 'wirechat.chat' || !window.historyBudget || !component.canonical.historyLimit) return;
            const el = component.el.querySelector('[x-ref=main-chat-body]');
            if (!el) return;
            owners.set(el, component);
            // Give the list exactly one scroll controller. Livewire continues
            // to manage the header, composer and the rest of the component.
            Alpine.mutateDom(() => {
                for (const name of el.getAttributeNames()) {
                    if (name.startsWith('@') || ['x-init', 'x-bind:class'].includes(name)) el.removeAttribute(name);
                }
                el.setAttribute('x-data', 'studyViewport');
            });
        });
        Livewire.hook('morph.updating', ({ el, toEl, skip }) => {
            const viewport = instances.get(el);
            if (!viewport) return;
            skip();
            viewport.receive(toEl);
        });
    });
})();
