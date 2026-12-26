import { component, type Id, type Stop } from './alpine';
import { localizeChatTimes } from './local-time';

interface HistoryWire {
    $el: HTMLElement;
    canLoadNewer: boolean;
    canLoadOlder: boolean;
    hasUnfetchedTail: boolean;
    anchorId: Id | null;
    olderId: Id | null;
    newerId: Id | null;
    loadNewer(): Promise<void>;
    loadOlder(): Promise<void>;
    pendingReadId: Id | null;
    readingHistory: boolean;
    $set(field: 'readingHistory', value: boolean, live: false): void;
    acknowledgeVisibleTail(id: Id): Promise<void>;
}

export function wirechatHistory(el: HTMLElement, $wire: HistoryWire) {
    let requestedEdge: Id | null = null;
    let renderedTail = $wire.newerId;
    // Both controllers use the same test. A hidden widget can still have
    // dimensions and a virtual spacer can reach the bottom without the row.
    let confirmingTail = false;
    let resumeLiveEnd = false;
    let tailInView = true;
    let clippedEnd: Id | null = null;
    let stopTailObserver: Stop | undefined;

    function atBottom(el: HTMLElement): boolean {
        return el.scrollHeight - el.clientHeight - el.scrollTop <= 1;
    }

    // A scrollable host can clip the end of a widget while both the last
    // row and its scroll container still fit inside the browser window.
    // Observe the actual end against the viewport, independently of paging.
    function observeVisibleTail(marker: Element | null, stable: () => boolean, recover: Stop): Stop | undefined {
        if (!marker || !('IntersectionObserver' in window)) return;
        let stopped = false;
        tailInView = false;
        const observer = new IntersectionObserver(entries => {
            const entry = entries.at(-1);
            if (stopped || !entry) return;
            const wasVisible = tailInView;
            tailInView = entry.isIntersecting && entry.intersectionRatio > 0;
            if (el.clientHeight && (!stable() || !atBottom(el))) return;

            // The host can return to a list already at its maximum scrollTop.
            // Recover only new deliveries at the very same live edge, using
            // the normal guarded append so the reader keeps their place.
            const live = document.visibilityState === 'visible' && $wire.anchorId == null;
            if (wasVisible && !tailInView && live && !$wire.readingHistory && !$wire.canLoadNewer) {
                clippedEnd = $wire.newerId;
            }
            const missed = live && clippedEnd != null && clippedEnd === $wire.newerId &&
                $wire.canLoadNewer && $wire.hasUnfetchedTail && tailVisible(el);
            if (tailInView) clippedEnd = null;
            readPosition(el);
            if (missed) recover();
        }, { threshold: 0.01 });
        observer.observe(marker);
        return () => {
            stopped = true;
            observer.disconnect();
        };
    }

    function tailVisible(el: HTMLElement): boolean {
        if (!tailInView || !el.clientHeight || !atBottom(el)) return false;
        const id = $wire.newerId;
        if (id == null) return true;
        const row = el.querySelector(`[data-message-id='${CSS.escape(String(id))}']`);
        if (!row || getComputedStyle(row).visibility !== 'visible') return false;
        const box = row.getBoundingClientRect();
        const viewport = el.getBoundingClientRect();
        return box.height > 0 && box.bottom > Math.max(viewport.top, 0) &&
            box.bottom <= Math.min(viewport.bottom, innerHeight) + 1 &&
            box.right > Math.max(viewport.left, 0) && box.left < Math.min(viewport.right, innerWidth);
    }

    function readPosition(el: HTMLElement) {
        if (!el?.isConnected) return;
        if (!atBottom(el)) clippedEnd = null;
        const hidden = document.visibilityState !== 'visible';
        // A delivery while hidden can set canLoadNewer. Resume the normal
        // reconnect path only if this reader had been following the end.
        if (hidden && !$wire.readingHistory && !$wire.canLoadNewer) resumeLiveEnd = true;
        const readingHistory = hidden || ($wire.canLoadNewer && !resumeLiveEnd) || !tailVisible(el);
        if (!hidden) resumeLiveEnd = false;
        if ($wire.readingHistory !== readingHistory) $wire.$set('readingHistory', readingHistory, false);

        const id = $wire.pendingReadId;
        if (readingHistory || $wire.canLoadNewer || id == null || id !== $wire.newerId || confirmingTail) return;
        confirmingTail = true;
        $wire.acknowledgeVisibleTail(id).finally(() => { confirmingTail = false; });
    }

    return component<HistoryWire>()({
        el,
        init() {
            this.lastScrollTop = el.scrollTop;
            stopTailObserver = observeVisibleTail(el.querySelector('[data-wc-history-tail]'),
                () => !this.loadingOlder && !this.loadingNewer && !this.centering && !this.clampedByLayout(),
                () => this.loadNewerIfNeeded());
            this.localizeChatTimes();
            this.observePrependedMessageResizes();
            if ('MutationObserver' in window) {
                this.localTimeObserver = new MutationObserver(records => {
                    if (records.some(record => record.target === el)) {
                        // On reconnect WebKit can clamp scrollTop while replacing
                        // a full window. Ignore only that exact offset. Movement
                        // after the replacement still cancels following the end.
                        if (this.followBottom && !$wire.canLoadNewer && renderedTail !== $wire.newerId) {
                            this.lastScrollTop = el.scrollTop;
                        }
                        renderedTail = $wire.newerId;
                        this.observePrependedMessageResizes();
                        this.queuePrependRestore();
                    }
                    this.queueLocalTimeUpdate();
                });
                this.localTimeObserver.observe(el, { childList: true, characterData: true, subtree: true });
            }
            this.scrollTimer = setTimeout(() => this.queueFrame(() => this.scrollToBottom()), 100);
            this.revealTimer = setTimeout(() => { this.initializing = false; }, 220);
        },

        readPosition,
        observeVisibleTail,
        onScrollToMessage(event: CustomEvent<{ id: Id }>) {
            if (event.target !== $wire.$el && event.target !== window) return;
            if (event.detail?.id != null) this.scrollToMessageCenterWithRetry(event.detail.id);
        },
        onOlderLoaded(event: Event) {
            if (event.target === $wire.$el || event.target === window) this.restoreAfterOlderLoaded();
        },
        onScrollBottom(event: Event) {
            if (event.target !== window && event.target !== $wire.$el && event.target !== $wire.$el.closest('[data-wc-widget]')) return;
            this.queueFrame(() => {
                el.style.overflowY = 'hidden';
                this.scrollToBottom();
                el.style.overflowY = 'auto';
            });
        },

        // paging guards
        loadingOlder: false,
        loadingNewer: false,
        pendingPrependRestore: false,

        // First visible row, shared by both paging directions.
        anchorId: null as string | null,
        anchorOffset: 0,

        jumpSeq: 0,
        centering: false,
        disposed: false,
        frames: new Set<number>(),
        highlights: new Map<Element, number>(),
        scrollTimer: undefined as number | undefined,
        revealTimer: undefined as number | undefined,

        queueFrame(callback: Stop) {
            if (this.disposed) return;
            const frame = requestAnimationFrame(() => {
                this.frames.delete(frame);
                if (!this.disposed && this.el.isConnected) callback();
            });
            this.frames.add(frame);
        },

        // A late decode can resize a row long after the page was inserted.
        // Only the current window and its scroll container need observing.
        prependResizeObserver: null as ResizeObserver | null,
        observedRows: new Set<Element>(),
        prependRestoreQueued: false,
        followBottom: false,

        // manual scroll detection
        lastScrollTop: 0,

        // initial load guard
        initializing: true,

        captureAnchor() {
            const container = this.el;
            if (!container?.clientHeight) return;

            this.followBottom = !$wire.canLoadNewer && atBottom(container);
            readPosition(container);
            const containerTop = container.getBoundingClientRect().top;
            const nodes = container.querySelectorAll('[data-message-id]');

            for (const node of nodes) {
                const rect = node.getBoundingClientRect();
                if (rect.bottom >= containerTop + 1 && rect.top < containerTop + container.clientHeight) {
                    this.anchorId = node.getAttribute('data-message-id');
                    this.anchorOffset = rect.top - containerTop;
                    return;
                }
            }

            this.anchorId = null;
            this.anchorOffset = 0;
        },

        restoreToAnchor() {
            const container = this.el;
            if (!container?.clientHeight) return;
            if (this.followBottom && !$wire.canLoadNewer) {
                this.scrollToBottom();
                return;
            }
            if (!this.anchorId) return;

            const containerTop = container.getBoundingClientRect().top;
            const node = container.querySelector(`[data-message-id='${CSS.escape(this.anchorId)}']`);
            if (!node) {
                this.captureAnchor();
                return;
            }

            const rect = node.getBoundingClientRect();
            const newOffset = rect.top - containerTop;

            // Preserve the original fractional offset across repeated width changes.
            if (Math.abs(newOffset - this.anchorOffset) > 0.5) {
                container.scrollTop += newOffset - this.anchorOffset;
            }
            this.lastScrollTop = container.scrollTop;
            // A shorter last row or taller viewport can expose the end without a scroll event.
            if (!$wire.canLoadNewer && atBottom(container)) this.captureAnchor();
        },

        queuePrependRestore() {
            if (this.prependRestoreQueued) return;
            this.prependRestoreQueued = true;

            this.queueFrame(() => {
                this.prependRestoreQueued = false;

                if (!this.centering && !this.loadingNewer && !this.loadingOlder) this.restoreToAnchor();
            });
        },

        stopPrependResizeObserver() {
            this.prependResizeObserver?.disconnect();
            this.prependResizeObserver = null;
            this.observedRows.clear();
            this.prependRestoreQueued = false;
            this.anchorId = null;
            this.anchorOffset = 0;
        },

        observePrependedMessageResizes() {
            const container = this.el;
            if (this.disposed || !container || !('ResizeObserver' in window)) return;
            if (!this.prependResizeObserver) {
                this.prependResizeObserver = new ResizeObserver(() => this.queuePrependRestore());
                this.prependResizeObserver.observe(container);
            }
            for (const node of this.observedRows) {
                if (node.parentElement !== container) {
                    this.prependResizeObserver.unobserve(node);
                    this.observedRows.delete(node);
                }
            }
            for (const node of container.children) {
                if (this.observedRows.has(node)) continue;
                this.observedRows.add(node);
                this.prependResizeObserver.observe(node, { box: 'border-box' });
            }
        },

        restoreAfterOlderLoaded() {
            if (!this.pendingPrependRestore) return;
            this.pendingPrependRestore = false;
            this.queueFrame(() => {
                this.restoreToAnchor();

                this.queueFrame(() => {
                    this.restoreToAnchor();
                    this.observePrependedMessageResizes();
                    this.loadingOlder = false;
                });
            });
        },

        isNearTop() {
            const c = this.el;
            return c && c.scrollTop <= 10 && !this.loadingOlder && !this.pendingPrependRestore;
        },

        isNearBottom() {
            const c = this.el;
            return c && (c.scrollHeight - (c.scrollTop + c.clientHeight)) <= 30 && !this.loadingNewer;
        },

        async loadOlderWithStableScroll() {
            if (this.loadingOlder || this.loadingNewer || this.pendingPrependRestore) return;
            if (!$wire.canLoadOlder) return;

            this.jumpSeq++;
            requestedEdge = $wire.olderId;
            this.loadingOlder = true;
            this.captureAnchor();
            this.pendingPrependRestore = true;

            try {
                await $wire.loadOlder();

                // Hydration may have removed the older cursor before the call.
                this.restoreAfterOlderLoaded();
            } catch (error) {
                this.pendingPrependRestore = false;
                this.loadingOlder = false;
                this.captureAnchor();
            }
        },

        loadNewerIfNeeded() {
            if (this.loadingOlder || this.loadingNewer || this.pendingPrependRestore) return;
            if (!$wire.canLoadNewer) return;

            // Appending can now remove rows above the viewport.
            this.captureAnchor();
            requestedEdge = $wire.newerId;
            this.loadingNewer = true;

            $wire.loadNewer().finally(() => {
                this.queueFrame(() => {
                    this.restoreToAnchor();
                    this.loadingNewer = false;
                    // The awaited row may have been deleted. In that case the
                    // end is already visible and there is no new scroll event.
                    if (!$wire.canLoadNewer) this.captureAnchor();
                    this.observePrependedMessageResizes();
                });
            });
        },

        scrollToMessageCenter(id: Id) {
            const container = this.el;
            if (!container) return false;

            const node = container.querySelector(`[data-message-id='${CSS.escape(String(id))}']`);
            if (!node) return false;

            const rect = node.getBoundingClientRect();
            container.scrollTop += rect.top - container.getBoundingClientRect().top + (rect.height - container.clientHeight) / 2;
            this.lastScrollTop = container.scrollTop;
            this.captureAnchor();

            node.classList.add('ring-2', 'ring-offset-2', 'ring-primary-500');
            clearTimeout(this.highlights.get(node));
            this.highlights.set(node, setTimeout(() => {
                this.highlights.delete(node);
                node.classList.remove('ring-2', 'ring-offset-2', 'ring-primary-500');
            }, 1200));

            return true;
        },

        scrollToMessageCenterWithRetry(id: Id, tries = 40) {
            this.jumpSeq++;
            this.centering = true;
            const seq = this.jumpSeq;

            const tick = () => {
                if (seq !== this.jumpSeq) return;

                // After the first attempt a scroll can cancel retries even
                // at an edge, just as it can anywhere in the list.
                this.centering = false;
                if (this.scrollToMessageCenter(id) || tries <= 0) return;

                tries--;
                this.queueFrame(tick);
            };

            this.queueFrame(tick);
        },

        scrollToBottom() {
            if (!this.el) return;
            this.el.scrollTop = this.el.scrollHeight;
            this.lastScrollTop = this.el.scrollTop;
            this.followBottom = !$wire.canLoadNewer;
            readPosition(this.el);
        },

        localTimeObserver: null as MutationObserver | null,
        localTimeUpdateScheduled: false,

        queueLocalTimeUpdate() {
            if (this.localTimeUpdateScheduled) return;

            this.localTimeUpdateScheduled = true;
            this.queueFrame(() => {
                this.localTimeUpdateScheduled = false;
                this.localizeChatTimes();
            });
        },

        localizeChatTimes() {
            return localizeChatTimes(this.el);
        },

        destroy() {
            this.disposed = true;
            clearTimeout(this.scrollTimer);
            clearTimeout(this.revealTimer);
            this.frames.forEach(frame => cancelAnimationFrame(frame));
            this.frames.clear();
            this.highlights.forEach(timer => clearTimeout(timer));
            this.highlights.clear();
            this.localTimeObserver?.disconnect();
            stopTailObserver?.();
            this.stopPrependResizeObserver();
        },

        clampedByLayout() {
            const bottom = el.scrollHeight - el.clientHeight;
            return this.lastScrollTop > bottom + 1 && Math.abs(el.scrollTop - bottom) <= 1;
        },

        onScroll() {
            const c = this.el;
            if (!c) return;

            const currentTop = c.scrollTop;
            if (currentTop === this.lastScrollTop) return;
            // While the request is in flight, the reader may still move.
            // After the cursor changes, ignore any clamp caused by the morph.
            if ((this.loadingOlder && requestedEdge !== $wire.olderId) ||
                (this.loadingNewer && requestedEdge !== $wire.newerId)) return;
            // After text rewraps, a browser scroll event can arrive before
            // ResizeObserver. Preserve the old row only at the forced limit.
            if (this.anchorId && this.clampedByLayout()) {
                this.queuePrependRestore();
                return;
            }
            // Before the first jump frame, replacing all the rows can clamp
            // scrollTop at the bottom or reset it to zero in WebKit.
            const bottom = c.scrollHeight - c.clientHeight;
            if (this.centering && (currentTop <= 1 || Math.abs(currentTop - bottom) <= 1)) return;
            this.centering = false;
            this.jumpSeq++;
            this.lastScrollTop = currentTop;
            this.captureAnchor();

            if (this.isNearTop()) this.loadOlderWithStableScroll();
            if (this.isNearBottom()) this.loadNewerIfNeeded();
        },

        messageToken(event: Event) {
            return event.target instanceof Element
                ? event.target.closest<HTMLElement>('[data-message-id]')?.dataset.messageToken
                : undefined;
        },
    });
}
