import { markQuote, selectedQuote, type Selected } from './quote-selection';
import { component, type Id, type Stop } from './alpine';
import { fadeIn } from './fade';
import { historyViewport, type MorphWire } from './history-viewport';
import { localizeChatTimes } from './local-time';
import { messageGestures } from './message-menu';

interface HistoryWire extends MorphWire {
    reactToMessage(token: string, emoji: string): Promise<void>;
    $el: HTMLElement;
    chunk: number;
    hasUnfetchedTail: boolean;
    anchorId: Id | null;
    olderId: Id | null;
    newerId: Id | null;
    pendingReadId: Id | null;
    readingHistory: boolean;
    acknowledgeVisibleTail(id: Id): Promise<void>;
    setQuotedReply(token: string, quote: string, offset: number): Promise<void>;
    jumpToMessage(id: number): Promise<void>;
}

export function wirechatHistory(el: HTMLElement, $wire: HistoryWire) {
    let requestedEdge: Id | null = null;
    let filledFrom: Id | null = null;
    let renderedTail = $wire.newerId;
    // Both controllers use the same test. A hidden widget can still have
    // dimensions and a virtual spacer can reach the bottom without the row.
    let confirmingTail = false;
    let resumeLiveEnd = false;
    let placingHiddenEnd = false;
    let tailInView = true;
    let clippedEnd: Id | null = null;
    let clampedTop: number | undefined;
    let wheelPending = false;
    let resizedEnd: number | undefined;
    let wheelSeq = 0;
    let observedTail: Element | null = null;
    let stopTailObserver: Stop | undefined;
    let reobserveTail: Stop | undefined;
    let afterIntersection: Stop | undefined;
    let viewport: ReturnType<typeof historyViewport>;

    function atBottom(el: HTMLElement): boolean {
        return el.scrollHeight - el.clientHeight - el.scrollTop <= 1;
    }

    // The mounted band can end above the latest server row. The
    // container's maximum scrollTop alone cannot identify the tail.
    function atRenderedEnd(el: HTMLElement, nodes = el.querySelectorAll('[data-message-id]')) {
        // A hidden visit can learn about a delivery before the browser
        // places its cached end. Keep following that end on reveal. A
        // jump or a page evicted while reading history cannot opt in.
        const returning = resumeLiveEnd && $wire.hasUnfetchedTail && $wire.anchorId == null;
        return (!$wire.canLoadNewer || returning) && atBottom(el)
            && ($wire.newerId == null || nodes[nodes.length - 1]?.getAttribute('data-message-id') === String($wire.newerId));
    }

    // A scrollable host can clip the end of a widget while both the last
    // row and its scroll container still fit inside the browser window.
    // Observe the actual end against the viewport, independently of paging.
    function observeVisibleTail(marker: Element | null, stable: () => boolean, recover: Stop, fill?: Stop): Stop | undefined {
        if (!marker || !('IntersectionObserver' in window)) return;
        let stopped = false;
        tailInView = false;
        const observer = new IntersectionObserver(entries => {
            const entry = entries.at(-1);
            if (stopped || !entry) return;
            const wasVisible = tailInView;
            tailInView = entry.isIntersecting && entry.intersectionRatio > 0;
            if (afterIntersection) {
                const resume = afterIntersection;
                afterIntersection = undefined;
                resume();
                return;
            }
            // A preview can resize the scroll container before the frame that
            // restores its position. Remember only a previously visible end.
            if (wasVisible && !tailInView) {
                const live = document.visibilityState === 'visible' && $wire.anchorId == null;
                clippedEnd = live && !$wire.readingHistory && !$wire.canLoadNewer ? $wire.newerId : null;
            }
            if (el.clientHeight && (!stable() || !atBottom(el))) return;

            readPosition(el);
            if (!recoverClippedEnd(recover) && tailInView) fill?.();
        }, { threshold: 0.01 });
        observer.observe(marker);
        reobserveTail = () => {
            // Discard entries queued before placing the cached live end.
            observer.unobserve(marker);
            observer.takeRecords?.();
            observer.observe(marker);
        };
        return () => {
            stopped = true;
            reobserveTail = undefined;
            observer.disconnect();
        };
    }

    // The end can reappear before a delivery or reconnect response has
    // reached the browser. Wait for both signals, in either order.
    function recoverClippedEnd(recover: Stop) {
        if (clippedEnd == null || !tailInView || viewport?.pagingBlocked) return false;
        const same = document.visibilityState === 'visible' && $wire.anchorId == null && clippedEnd === $wire.newerId;
        if (same && !$wire.canLoadNewer) return false;
        const missed = same && $wire.canLoadNewer && $wire.hasUnfetchedTail && tailVisible(el);
        clippedEnd = null;
        if (missed) recover();
        return missed;
    }

    function tailVisible(el: HTMLElement): boolean {
        if (!tailInView || observedTail?.isConnected === false || !el.clientHeight || !atBottom(el)) return false;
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
        if (!el?.isConnected || viewport?.recovering) return;
        const hidden = document.visibilityState !== 'visible';
        if (hidden || $wire.anchorId != null || !atBottom(el)) clippedEnd = null;
        // A delivery while hidden can set canLoadNewer. Resume the normal
        // reconnect path only if this reader had been following the end.
        if (hidden && !$wire.readingHistory && !$wire.canLoadNewer) resumeLiveEnd = true;
        const readingHistory = hidden || ($wire.canLoadNewer && !resumeLiveEnd) || !tailVisible(el);
        // A tab can become visible before its first layout and intersection.
        // Keep the live intent until the held end is actually visible.
        if (!hidden && (!placingHiddenEnd || !readingHistory)) {
            resumeLiveEnd = false;
            placingHiddenEnd = false;
        }
        if ($wire.readingHistory !== readingHistory) $wire.$set('readingHistory', readingHistory, false);

        const id = $wire.pendingReadId;
        if (readingHistory || $wire.canLoadNewer || id == null || id !== $wire.newerId || confirmingTail) return;
        confirmingTail = true;
        // A newer pending ID may already have intersected while this call was
        // in flight. Recheck its actual visibility. Never loop on a failed or
        // stale receipt for the same ID; a later visibility change can retry.
        const release = () => {
            if (!confirmingTail) return;
            confirmingTail = false;
            if ($wire.pendingReadId != null && $wire.pendingReadId !== id) readPosition(el);
        };
        $wire.acknowledgeVisibleTail(id).then(release, release);
    }

    return component<HistoryWire>()({
        ...messageGestures(),
        el,
        init() {
            this.lastScrollTop = el.scrollTop;
            viewport = historyViewport(el, $wire, this, () => {
                if (!this.disposed && !this.centering) this.restoreToAnchor();
            });
            const trackTail = () => {
                const marker = el.querySelector('[data-wc-history-tail]');
                if (marker === observedTail) return;
                stopTailObserver?.();
                observedTail = marker;
                // A new marker must earn its own visibility. Older published
                // views without a marker keep the geometry check.
                tailInView = true;
                stopTailObserver = observeVisibleTail(marker,
                    () => !this.loadingOlder && !this.loadingNewer && !this.centering && !this.clampedByLayout(),
                    () => this.loadNewerIfNeeded(), () => this.fillViewport());
            };
            trackTail();
            this.localizeChatTimes();
            this.observePrependedMessageResizes();
            if ('MutationObserver' in window) {
                this.localTimeObserver = new MutationObserver(records => {
                    if (this.disposed) return;
                    if (records.some(record => record.target === el)) {
                        trackTail();
                        // On reconnect WebKit can clamp scrollTop while replacing
                        // a full window. Ignore only that exact offset. Movement
                        // after the replacement still cancels following the end.
                        if (this.followBottom && !$wire.canLoadNewer && renderedTail !== $wire.newerId) {
                            this.lastScrollTop = el.scrollTop;
                        }
                        // A message that has just arrived at the end fades in. Rows that
                        // paging or a jump brings in appear as they are.
                        if (renderedTail != null && $wire.newerId != null && renderedTail !== $wire.newerId
                            && $wire.anchorId == null && !$wire.canLoadNewer) {
                            fadeIn(el.querySelector?.(`[data-message-id="${$wire.newerId}"]`));
                        }
                        renderedTail = $wire.newerId;
                        this.observePrependedMessageResizes();
                        this.queuePrependRestore();
                    }
                    this.queueLocalTimeUpdate();
                });
                this.localTimeObserver.observe(el, { childList: true, characterData: true, subtree: true });
            }
            // A cached document can initialize in the background, before
            // either the first intersection or the next visibility change.
            if (document.visibilityState !== 'visible') readPosition(el);
            const refill = viewport?.resume();
            if (refill && !this.anchorId && !$wire.canLoadNewer && document.visibilityState === 'visible') {
                // A former live end can return inside a clipped widget. Place
                // it first, then let its marker report visibility before a
                // resync can advance the participant's read position.
                this.queueFrame(() => {
                    this.scrollToBottom();
                    const sync = async () => {
                        readPosition(el);
                        if (this.followBottom && !tailVisible(el)) clippedEnd = $wire.newerId;
                        await refill();
                        if (!this.disposed && el.isConnected) recoverClippedEnd(() => this.loadNewerIfNeeded());
                    };
                    // Intersection delivery can take more than one frame.
                    if (reobserveTail && document.visibilityState === 'visible') {
                        afterIntersection = sync;
                        reobserveTail();
                    } else this.queueFrame(sync);
                });
            } else {
                placingHiddenEnd = !!refill && !this.anchorId && resumeLiveEnd && !$wire.canLoadNewer && $wire.anchorId == null;
                if (refill) queueMicrotask(refill);
                if (this.anchorId) this.queuePrependRestore();
                else this.scrollTimer = setTimeout(() => this.queueFrame(() => {
                    if (this.scrollTimer !== undefined) this.scrollToBottom();
                }), 100);
            }
            this.revealTimer = setTimeout(() => {
                this.initializing = false;
                this.fillViewport();
            }, 220);
        },

        readPosition(container: HTMLElement) {
            // The browser may still be throttling the initial timer on
            // visibilitychange. Place the old end before reconnect runs.
            // scrollToBottom still waits for the real marker to intersect.
            if (placingHiddenEnd && document.visibilityState === 'visible' && container.clientHeight) {
                clearTimeout(this.scrollTimer);
                this.scrollTimer = undefined;
                this.scrollToBottom();
                return;
            }
            readPosition(container);
        },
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
        canPageWithoutScroll: false,

        fillViewport() {
            if (!viewport || this.initializing || this.disposed || viewport.pagingBlocked || !el.clientHeight) return;
            const fits = el.scrollHeight - el.clientHeight <= 1;
            this.canPageWithoutScroll = fits;
            // Only fill a visible, live end. Do not evict the tail, chase a
            // jump, retry a failed cursor in a loop or turn a read into a write.
            if (!fits || this.loadingOlder || this.loadingNewer || this.centering || !$wire.canLoadOlder ||
                $wire.canLoadNewer || $wire.anchorId != null || filledFrom === $wire.olderId ||
                document.visibilityState !== 'visible' || !tailVisible(el)) return;
            const count = Object.values($wire.loadedMessages).flat().length;
            const limit = Number(el.dataset.wcHistoryLimit);
            if (!Number.isInteger(limit) || count + $wire.chunk > limit) return;
            filledFrom = $wire.olderId;
            this.loadOlderWithStableScroll();
        },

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

        capturePagingAnchor() {
            // The final keyboard or kinetic step can land before its scroll
            // event. The DOM still has the old page, but the wire already has
            // the new cursor. Only capture geometry until they agree.
            if ((!this.loadingOlder && !this.loadingNewer) || !el.clientHeight || el.scrollTop === this.lastScrollTop ||
                el.scrollTop === clampedTop || this.clampedByLayout()) return;
            viewport?.scroll(el.scrollTop - this.lastScrollTop);
            this.captureAnchor(false);
        },

        captureAnchor(trackRead = true) {
            const container = this.el;
            if (!container?.clientHeight || viewport?.recovering) return;

            clampedTop = undefined;
            this.lastScrollTop = container.scrollTop;
            const nodes = container.querySelectorAll('[data-message-id]');
            this.followBottom = atRenderedEnd(container, nodes);
            if (trackRead) readPosition(container);
            const containerTop = container.getBoundingClientRect().top;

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
            if (!container?.clientHeight || viewport?.recovering) return;
            viewport?.resize();
            if (!this.loadingNewer && !this.loadingOlder && recoverClippedEnd(() => this.loadNewerIfNeeded())) return;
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
            if (!this.loadingNewer && !$wire.canLoadNewer && atBottom(container)) this.captureAnchor();
        },

        queuePrependRestore() {
            if (this.prependRestoreQueued) return;
            this.prependRestoreQueued = true;

            const restore = () => {
                this.prependRestoreQueued = false;
                wheelPending = false;
                const forced = clampedTop;
                clampedTop = undefined;

                if (this.centering || this.loadingNewer || this.loadingOlder) return;
                // Input can move the list in this frame before its scroll
                // event arrives. Capture that position before restoring a
                // stale anchor, unless the browser just clamped the offset.
                if (this.anchorId && el.clientHeight && el.scrollTop !== this.lastScrollTop &&
                    el.scrollTop !== forced && !this.clampedByLayout()) {
                    this.onScroll();
                    if (this.loadingNewer || this.loadingOlder) return;
                }
                const previous = this.lastScrollTop;
                this.restoreToAnchor();
                if (this.followBottom && previous !== this.lastScrollTop) {
                    resizedEnd = this.lastScrollTop;
                    this.queueFrame(() => { resizedEnd = undefined; });
                }
                this.fillViewport();
            };
            this.queueFrame(() => {
                // A write can cancel an asynchronous wheel scroll before
                // its first movement. A nested scroller may also consume
                // the wheel, so never defer the same restore twice.
                if (wheelPending && el.scrollTop === this.lastScrollTop) this.queueFrame(restore);
                else restore();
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
                    this.fillViewport();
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
            if (viewport?.pagingBlocked || this.loadingOlder || this.loadingNewer || this.pendingPrependRestore) return;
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
            if (viewport?.pagingBlocked || this.loadingOlder || this.loadingNewer || this.pendingPrependRestore) return;
            if (!$wire.canLoadNewer) return;

            // Appending can now remove rows above the viewport.
            this.captureAnchor();
            requestedEdge = $wire.newerId;
            this.loadingNewer = true;

            const finish = () => {
                this.restoreToAnchor();
                this.loadingNewer = false;
                // The awaited row may have been deleted. In that case the
                // end is already visible and there is no new scroll event.
                if (!$wire.canLoadNewer) this.captureAnchor();
                this.observePrependedMessageResizes();
                this.fillViewport();
            };
            return $wire.loadNewer().then(() => this.queueFrame(() => {
                // A composer or a host can still resize in the first frame.
                // Keep the old anchor until the new end has its final geometry.
                if (!$wire.canLoadNewer && requestedEdge !== $wire.newerId) this.queueFrame(finish);
                else finish();
            }), () => {
                this.loadingNewer = false;
            });
        },

        scrollToMessageCenter(id: Id) {
            const container = this.el;
            if (!container) return false;
            viewport?.reveal(id);

            const node = container.querySelector(`[data-message-id='${CSS.escape(String(id))}']`);
            if (!node) return false;

            const rect = node.getBoundingClientRect();
            container.scrollTop += rect.top - container.getBoundingClientRect().top + (rect.height - container.clientHeight) / 2;
            this.lastScrollTop = container.scrollTop;
            this.captureAnchor();

            if (this.quoteTarget?.id === String(id)) {
                const clear = markQuote(node, this.quoteTarget);
                this.quoteTarget = undefined;
                if (clear) setTimeout(clear, 2000);
            }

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
            if (!this.el || viewport?.recovering) return;
            if ($wire.newerId != null) viewport?.reveal($wire.newerId);
            this.el.scrollTop = this.el.scrollHeight;
            this.lastScrollTop = this.el.scrollTop;
            // A background resync can flag new deliveries while keeping
            // this same end. Retain its pixel anchor until it is visible.
            if (this.el.clientHeight) this.captureAnchor();
            else readPosition(this.el);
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
            confirmingTail = false;
            this.stopPress();
            clearTimeout(this.scrollTimer);
            clearTimeout(this.revealTimer);
            this.frames.forEach(frame => cancelAnimationFrame(frame));
            this.frames.clear();
            this.highlights.forEach(timer => clearTimeout(timer));
            this.highlights.clear();
            this.localTimeObserver?.disconnect();
            viewport?.destroy();
            stopTailObserver?.();
            afterIntersection = undefined;
            observedTail = null;
            stopTailObserver = undefined;
            this.stopPrependResizeObserver();
        },

        clampedByLayout() {
            const bottom = el.scrollHeight - el.clientHeight;
            return this.lastScrollTop > bottom + 1 && Math.abs(el.scrollTop - bottom) <= 1;
        },

        onWheel(event: WheelEvent) {
            const seq = ++wheelSeq;
            if (!event.deltaY || event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            if (this.prependRestoreQueued) wheelPending = true;

            // WebKit can deliver a wheel after a clamp has already canceled
            // the native movement. Only consider an upward pixel gesture at
            // the live end in that layout frame. Leave nested scroll areas,
            // keyboard controls and line/page scrolling to the browser.
            if (!event.isTrusted || event.deltaMode !== 0 || event.deltaY > -1 || Math.abs(event.deltaX) > -event.deltaY ||
                !this.followBottom || $wire.canLoadNewer || this.loadingOlder || this.loadingNewer || this.centering) return;
            const top = el.scrollTop;
            if (top < 1 || (resizedEnd !== top && !this.clampedByLayout()) || !atBottom(el)) return;
            for (let node = event.target as Element | null; node && node !== el; node = node.parentElement) {
                if (!node.matches || node.matches('textarea, select, input, [contenteditable]') ||
                    (node.scrollHeight > node.clientHeight + 1 && getComputedStyle(node).overflowY !== 'visible')) return;
            }
            const jump = this.jumpSeq;
            const tail = $wire.newerId;
            this.queueFrame(() => this.queueFrame(() => {
                if (seq !== wheelSeq || jump !== this.jumpSeq || event.defaultPrevented || document.visibilityState !== 'visible' ||
                    !this.followBottom || $wire.canLoadNewer || tail !== $wire.newerId || el.scrollTop !== top || !atBottom(el)) return;
                el.scrollTop += event.deltaY;
            }));
        },

        onScroll() {
            const c = this.el;
            if (!c || viewport?.recovering) return;

            const currentTop = c.scrollTop;
            if (currentTop === this.lastScrollTop) return;
            // While the request is in flight, the reader may still move.
            // After the cursor changes, ignore any clamp caused by the morph.
            if ((this.loadingOlder && requestedEdge !== $wire.olderId) ||
                (this.loadingNewer && requestedEdge !== $wire.newerId)) return;
            // After text rewraps, a browser scroll event can arrive before
            // ResizeObserver. Preserve the old row only at the forced limit.
            if (this.anchorId && this.clampedByLayout()) {
                // The container can shrink back before the queued frame.
                clampedTop = currentTop;
                this.queuePrependRestore();
                return;
            }
            // WebKit can clamp to an intermediate height while a shorter
            // jump window is being inserted. The old offset no longer fits.
            const bottom = c.scrollHeight - c.clientHeight;
            if (this.centering && (currentTop <= 1 || Math.abs(currentTop - bottom) <= 1 || this.lastScrollTop > bottom + 1)) return;
            if (placingHiddenEnd) {
                clearTimeout(this.scrollTimer);
                this.scrollTimer = undefined;
                resumeLiveEnd = false;
                placingHiddenEnd = false;
            }
            this.centering = false;
            this.jumpSeq++;
            const movement = currentTop - this.lastScrollTop;
            viewport?.scroll(movement);
            this.lastScrollTop = c.scrollTop;
            this.captureAnchor();

            // A short scroll range can be inside both thresholds at once.
            if (movement < 0 && this.isNearTop()) this.loadOlderWithStableScroll();
            if (movement > 0 && this.isNearBottom()) this.loadNewerIfNeeded();
        },

        messageToken(event: Event) {
            return event.target instanceof Element
                ? event.target.closest<HTMLElement>('[data-message-id]')?.dataset.messageToken
                : undefined;
        },

        // A selection is gone by the time a menu item is pressed, so it is kept from the press before.
        keepSelection(event: Event) {
            this.touched = (event as PointerEvent).pointerType === 'touch';
            const selected = selectedQuote(this.el);
            if (selected) this.selected = selected;
            else if (!(event.target instanceof Element && event.target.closest('[data-wc-message-menu]'))) this.selected = undefined;
        },
        selected: undefined as Selected | undefined,

        pinMessage(event: Event) {
            const token = this.messageToken(event);
            if (!token) return;
            this.$wire.$el.querySelector<HTMLElement>('[data-wc-pins]')?.dispatchEvent(new CustomEvent('wc-pin', { detail: { token } }));
        },

        moreReactions(event: Event) {
            this.tellReactions(event, 'wc-react-more');
        },
        showReactors(event: Event) {
            this.tellReactions(event, 'wc-reactors');
        },
        tellReactions(event: Event, name: string) {
            const token = this.messageToken(event);
            if (!token) return;
            this.$wire.$el.querySelector<HTMLElement>('[data-wc-reactions]')?.dispatchEvent(new CustomEvent(name, { detail: { token } }));
        },

        // A double tap or double click on a bubble leaves the quick reaction. A
        // double click on the text itself keeps selecting the word.
        quickReact(event: MouseEvent) {
            const target = event.target instanceof Element ? event.target : null;
            const bubble = target?.closest('[data-wc-message-content]');
            const row = bubble?.closest<HTMLElement>('[data-message-id]');
            if (!target || !bubble || !row?.dataset.messageToken || !row.querySelector('[dusk=message_reaction_picker]')) return;
            if (target.closest('a, button, input, textarea, select, form, video, audio, img, [data-wc-view]')) return;
            const emoji = this.$wire.$el.querySelector<HTMLElement>('[data-wc-reactions]')?.dataset.quick;
            if (!emoji) return;
            const selection = window.getSelection();
            if (!this.touched && selection && !selection.isCollapsed && selection.rangeCount
                && [...selection.getRangeAt(0).getClientRects()].some(box => event.clientX >= box.left && event.clientX <= box.right
                    && event.clientY >= box.top && event.clientY <= box.bottom)) return;
            selection?.removeAllRanges();
            void this.$wire.reactToMessage(row.dataset.messageToken, emoji);
        },
        touched: false,

        // The bar outside the rows opens the dialog and keeps what is selected.
        forwardMessage(event: Event) {
            this.tellSelection(event, 'wc-forward');
        },
        selectMessage(event: Event) {
            this.tellSelection(event, 'wc-select');
        },
        tellSelection(event: Event, name: string) {
            const row = event.target instanceof Element ? event.target.closest<HTMLElement>('[data-message-id]') : null;
            if (!row?.dataset.messageToken) return;
            this.$wire.$el.querySelector<HTMLElement>('[data-wc-forward]')?.dispatchEvent(new CustomEvent(name, {
                detail: { id: row.dataset.messageId, token: row.dataset.messageToken },
            }));
        },

        // Quotes what is selected in this message, or asks for the part to quote.
        quoteMessage(event: Event) {
            const row = event.target instanceof Element ? event.target.closest<HTMLElement>('[data-message-id]') : null;
            const text = row?.querySelector('[data-wc-text]')?.textContent;
            const token = row?.dataset.messageToken;
            if (!row || !text || !token) return;
            const selected = selectedQuote(this.el) ?? this.selected;
            this.selected = undefined;
            if (selected && selected.id === row.dataset.messageId) {
                window.getSelection()?.removeAllRanges();
                void this.$wire.setQuotedReply(token, selected.text, selected.offset);
                return;
            }
            this.$wire.$el.querySelector<HTMLElement>('[data-wc-quote-dialog]')?.dispatchEvent(new CustomEvent('wc-ask-quote', {
                detail: { id: Number(row.dataset.messageId), token, text },
            }));
        },

        quoteTarget: undefined as Selected | undefined,
        jumpToQuote(event: Event) {
            const quote = event.target instanceof Element ? event.target.closest<HTMLElement>('[data-wc-quote-id]') : null;
            const id = quote?.dataset.wcQuoteId;
            if (!quote || !id) return;
            this.quoteTarget = { id, text: quote.dataset.wcQuoteText ?? '', offset: Number(quote.dataset.wcQuoteOffset) };
            void this.$wire.jumpToMessage(Number(id));
        },

        // The dialog stands outside the rows, which come and go. It gets what it needs by value.
        askToDelete(event: Event) {
            const item = event.target instanceof Element ? event.target.closest<HTMLElement>('[data-wc-delete-everyone]') : null;
            const row = item?.closest<HTMLElement>('[data-message-id]');
            if (!item || !row) return;
            this.$wire.$el.querySelector<HTMLElement>('[data-wc-delete-dialog]')?.dispatchEvent(new CustomEvent('wc-ask-delete', {
                detail: { id: Number(row.dataset.messageId), token: row.dataset.messageToken, everyone: item.dataset.wcDeleteEveryone === '1' },
            }));
        },
    });
}
