import { containingWidget } from './dom';
import { markQuote } from './quote-selection';
import { component, type Id, type Stop } from './alpine';
import { fadeIn } from './fade';
import { historyViewport, type MorphWire } from './history-viewport';
import { localizeChatTimes } from './local-time';
import { messageActions } from './message-actions';
import { messageGestures } from './message-menu';
import { fromEnd, scrollBehavior } from './scroll';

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

/** Marks the row a jump arrived at. */
const marked = ['ring-2', 'ring-offset-2', 'ring-primary-500'];

export function wirechatHistory(el: HTMLElement, $wire: HistoryWire) {
    let requestedEdge: Id | null = null;
    let filledFrom: Id | null = null;
    let filledNewer: Id | null = null;
    let fillFailures = 0;
    let fillRetry: number | undefined;
    let touchedAt: number | undefined;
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
    let moving = false;
    let observedTail: Element | null = null;
    let stopTailObserver: Stop | undefined;
    let reobserveTail: Stop | undefined;
    let afterIntersection: Stop | undefined;
    let viewport: ReturnType<typeof historyViewport>;

    function atBottom(el: HTMLElement): boolean {
        return fromEnd(el) <= 1;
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
        ...messageActions(el),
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
            if (event.target !== window && event.target !== $wire.$el && event.target !== containingWidget($wire.$el)) return;
            this.queueFrame(() => this.scrollToBottom(true));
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
            // Fill only what is on screen and only up to the window's limit, so
            // nothing in view is evicted. Ask once for each cursor.
            if (!fits || this.loadingOlder || this.loadingNewer || this.centering ||
                document.visibilityState !== 'visible') return;
            const count = Object.values($wire.loadedMessages ?? {}).flat().length;
            const limit = Number(el.dataset.wcHistoryLimit);
            if (!Number.isInteger(limit) || count + $wire.chunk > limit) return;
            if ($wire.canLoadNewer) {
                if (filledNewer === $wire.newerId) return;
                filledNewer = $wire.newerId;
                void this.loadNewerIfNeeded();
                return;
            }
            if (!$wire.canLoadOlder || $wire.anchorId != null || filledFrom === $wire.olderId || !tailVisible(el)) return;
            filledFrom = $wire.olderId;
            this.loadOlderWithStableScroll();
        },

        // A history that fits sends no scroll events. The reader's gesture pages
        // it, also past the limit and after a request that failed.
        pageWithoutScroll(direction: number) {
            if (!direction || !el.clientHeight || el.scrollHeight - el.clientHeight > 1) return;
            if (direction < 0) this.loadOlderWithStableScroll();
            else this.loadNewerIfNeeded();
        },

        onTouchStart(event: TouchEvent) {
            this.stopJump();
            touchedAt = event.touches[0]?.clientY;
        },

        onTouchEnd(event: TouchEvent) {
            const end = event.changedTouches[0]?.clientY;
            if (touchedAt != null && end != null && Math.abs(end - touchedAt) > 30) this.pageWithoutScroll(touchedAt - end);
            touchedAt = undefined;
        },

        onPageKey(event: KeyboardEvent) {
            if (event.target !== el) return;
            this.stopJump();
            if (['ArrowUp', 'PageUp', 'Home'].includes(event.key)) this.pageWithoutScroll(-1);
            else if (['ArrowDown', 'PageDown', 'End'].includes(event.key)) this.pageWithoutScroll(1);
        },

        // A fill that failed is tried again a few times; then the next gesture asks.
        retryFill() {
            if (fillRetry !== undefined || fillFailures >= 3 || this.disposed) return;
            fillRetry = setTimeout(() => {
                fillRetry = undefined;
                filledFrom = filledNewer = null;
                this.fillViewport();
            }, 1000 * 3 ** fillFailures++);
        },

        // First visible row, shared by both paging directions.
        anchorId: null as string | null,
        anchorOffset: 0,

        jumpSeq: 0,
        centering: false,
        disposed: false,
        frames: new Set<number>(),
        highlights: new Map<Element, number>(),
        quoteClears: new Set<Stop>(),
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
            return c && fromEnd(c) <= 30 && !this.loadingNewer;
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
                fillFailures = 0;
            } catch (error) {
                this.pendingPrependRestore = false;
                this.loadingOlder = false;
                this.captureAnchor();
                this.retryFill();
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
                fillFailures = 0;
                // A composer or a host can still resize in the first frame.
                // Keep the old anchor until the new end has its final geometry.
                if (!$wire.canLoadNewer && requestedEdge !== $wire.newerId) this.queueFrame(finish);
                else finish();
            }), () => {
                this.loadingNewer = false;
                this.retryFill();
            });
        },

        stopJump() {
            if (!moving) return;
            moving = this.centering = false;
            this.jumpSeq++;
            this.captureAnchor();
        },

        // Intermediate animation frames are not paging gestures. Keep the
        // destination live across resizes and only acknowledge the final view.
        moveTo(destination: () => number, animate: boolean) {
            // A synchronous resize correction must not supersede pending input.
            const seq = animate || moving ? ++this.jumpSeq : this.jumpSeq;
            const target = () => Math.max(0, Math.min(destination(), el.scrollHeight - el.clientHeight));
            const distance = target() - el.scrollTop;
            const smooth = animate && el.clientHeight > 0 && Math.abs(distance) > 2 &&
                !this.loadingOlder && !this.loadingNewer && document.visibilityState === 'visible' &&
                scrollBehavior() === 'smooth';
            const finish = () => {
                if (moving) moving = this.centering = false;
                el.scrollTop = destination();
                this.lastScrollTop = el.scrollTop;
                if (el.clientHeight) this.captureAnchor();
                else readPosition(el);
            };
            if (!smooth) return finish();

            // A distant search hit may have replaced the whole mounted band.
            // Animate the approach inside it, without panning across empty spacers.
            const travel = Math.min(Math.abs(distance), el.clientHeight * 0.75);
            const from = target() - Math.sign(distance) * travel;
            const duration = Math.min(290, 145 + travel * 0.25);
            const start = performance.now();
            moving = this.centering = true;
            const step = () => {
                if (seq !== this.jumpSeq) return;
                if (el.scrollTop !== this.lastScrollTop) return this.onScroll();
                const time = (performance.now() - start) / duration;
                if (time >= 1 || document.visibilityState !== 'visible') return finish();
                el.scrollTop = from + (target() - from) * (1 - (1 - time) ** 3);
                this.lastScrollTop = el.scrollTop;
                this.queueFrame(step);
            };
            this.lastScrollTop = el.scrollTop;
            step();
        },

        scrollToMessageCenter(id: Id) {
            const container = this.el;
            if (!container) return false;
            viewport?.reveal(id);

            const node = container.querySelector(`[data-message-id='${CSS.escape(String(id))}']`);
            if (!node) return false;

            this.moveTo(() => {
                if (node.isConnected === false) return container.scrollTop;
                const rect = node.getBoundingClientRect();
                return container.scrollTop + rect.top - container.getBoundingClientRect().top + (rect.height - container.clientHeight) / 2;
            }, true);

            if (this.quoteTarget?.id === String(id)) {
                const clear = markQuote(node, this.quoteTarget);
                this.quoteTarget = undefined;
                if (clear) {
                    const done = () => {
                        clearTimeout(timer);
                        this.quoteClears.delete(done);
                        clear();
                    };
                    const timer = setTimeout(done, 2000);
                    this.quoteClears.add(done);
                }
            }

            node.classList.add(...marked);
            clearTimeout(this.highlights.get(node));
            this.highlights.set(node, setTimeout(() => {
                this.highlights.delete(node);
                node.classList.remove(...marked);
            }, 1200));

            return true;
        },

        scrollToMessageCenterWithRetry(id: Id, tries = 40) {
            this.stopJump();
            clearTimeout(this.scrollTimer);
            this.scrollTimer = undefined;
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

        scrollToBottom(animate = false) {
            if (!this.el || viewport?.recovering) return;
            if ($wire.newerId != null) viewport?.reveal($wire.newerId);
            this.moveTo(() => el.scrollHeight, animate);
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
            // The page can be kept for Back: no row may return still marked.
            this.highlights.forEach((timer, node) => {
                clearTimeout(timer);
                node.classList.remove(...marked);
            });
            this.highlights.clear();
            this.quoteClears.forEach(done => done());
            this.localTimeObserver?.disconnect();
            viewport?.destroy();
            stopTailObserver?.();
            afterIntersection = undefined;
            observedTail = null;
            stopTailObserver = undefined;
            clearTimeout(fillRetry);
            this.stopPrependResizeObserver();
        },

        clampedByLayout() {
            const bottom = el.scrollHeight - el.clientHeight;
            return this.lastScrollTop > bottom + 1 && Math.abs(el.scrollTop - bottom) <= 1;
        },

        onWheel(event: WheelEvent) {
            const seq = ++wheelSeq;
            if (!event.deltaY || event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            this.stopJump();
            this.pageWithoutScroll(event.deltaY);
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
            if (moving) {
                moving = this.centering = false;
                this.jumpSeq++;
            }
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
    });
}
