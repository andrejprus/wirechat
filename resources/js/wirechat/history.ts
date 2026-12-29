import { containingWidget } from './dom';
import { markQuote } from './quote-selection';
import { component, type Id, type Stop } from './alpine';
import { fadeIn } from './fade';
import { historyViewport, type MorphWire } from './history-viewport';
import { localizeChatTimes } from './local-time';
import { messageActions } from './message-actions';
import { messageGestures } from './message-menu';
import { fromEnd, scrollBehavior } from './scroll';
import { hasJump } from './search';

interface HistoryWire extends MorphWire {
    conversationId: Id | null;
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

const pageVisible = () => document.visibilityState === 'visible';

export function wirechatHistory(el: HTMLElement, $wire: HistoryWire) {
    // Keep per-frame work out of Alpine. Only this instance owns its timers,
    // observers and scroll offsets, and no template subscribes to them.
    let disposed = false;
    // The first placement at the end is still to come. A jump, the reader's own
    // scroll or a place found earlier withdraws it.
    let endDue = false;
    // Paging waits for this, also when the messages are shown before it.
    let settled = false;
    let revealTimer: number | undefined;
    let lastScrollTop = 0;
    let jumpSeq = 0;
    let centering = false;
    let moving = false;
    const frames = new Set<number>();
    const highlights = new Map<Element, number>();
    const quoteClears = new Set<Stop>();

    let localTimeObserver: MutationObserver | undefined;
    let localTimeUpdateScheduled = false;
    const observedRows = new Set<Element>();
    let pendingPrependRestore = false;
    let prependRestoreQueued = false;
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
    let observedTail: Element | null = null;
    let stopTailObserver: Stop | undefined;
    let reobserveTail: Stop | undefined;
    let afterIntersection: Stop | undefined;
    let viewport: ReturnType<typeof historyViewport>;

    function queueFrame(callback: Stop) {
        if (disposed) return;
        const frame = requestAnimationFrame(() => {
            frames.delete(frame);
            if (!disposed && el.isConnected) callback();
        });
        frames.add(frame);
    }

    function clampedByLayout() {
        const bottom = el.scrollHeight - el.clientHeight;
        return lastScrollTop > bottom + 1 && Math.abs(el.scrollTop - bottom) <= 1;
    }

    function messageRow(container: HTMLElement, id: Id) {
        return container.querySelector(`[data-message-id='${CSS.escape(String(id))}']`);
    }

    function atBottom(el: HTMLElement): boolean {
        return fromEnd(el) <= 1;
    }

    // The mounted band can end above the latest server row. The
    // container's maximum scrollTop alone cannot identify the tail.
    function atRenderedEnd(el: HTMLElement, nodes: NodeListOf<Element>) {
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
                const live = pageVisible() && $wire.anchorId == null;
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
        const same = pageVisible() && $wire.anchorId == null && clippedEnd === $wire.newerId;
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
        const row = messageRow(el, id);
        if (!row || getComputedStyle(row).visibility !== 'visible') return false;
        const box = row.getBoundingClientRect();
        const viewport = el.getBoundingClientRect();
        return box.height > 0 && box.bottom > Math.max(viewport.top, 0) &&
            box.bottom <= Math.min(viewport.bottom, innerHeight) + 1 &&
            box.right > Math.max(viewport.left, 0) && box.left < Math.min(viewport.right, innerWidth);
    }

    function readPosition(el: HTMLElement) {
        if (!el?.isConnected || viewport?.recovering) return;
        const hidden = !pageVisible();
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
            lastScrollTop = el.scrollTop;
            viewport = historyViewport(el, $wire, this, () => {
                if (!disposed && !centering) this.restoreToAnchor();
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
                    () => !this.paging && !centering && !clampedByLayout(),
                    () => this.loadNewerIfNeeded(), () => this.fillViewport());
            };
            trackTail();
            this.localizeChatTimes();
            this.observePrependedMessageResizes();
            if ('MutationObserver' in window) {
                localTimeObserver = new MutationObserver(records => {
                    if (disposed) return;
                    if (records.some(record => record.target === el)) {
                        trackTail();
                        // On reconnect WebKit can clamp scrollTop while replacing
                        // a full window. Ignore only that exact offset. Movement
                        // after the replacement still cancels following the end.
                        if (this.followBottom && !$wire.canLoadNewer && renderedTail !== $wire.newerId) {
                            lastScrollTop = el.scrollTop;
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
                localTimeObserver.observe(el, { childList: true, characterData: true, subtree: true });
            }
            // A cached document can initialize in the background, before
            // either the first intersection or the next visibility change.
            if (!pageVisible()) readPosition(el);
            const placeEnd = () => {
                if (!endDue) return;
                endDue = false;
                this.scrollToBottom();
            };
            // A search result has to be fetched first: the end would flash before it.
            const jumping = hasJump($wire.conversationId);
            // While this runs the area has no height yet. One frame later it has, and
            // what is placed there is already in the first picture the browser paints.
            const show = () => {
                if (!el.clientHeight) {
                    if (!settled) queueFrame(show);
                    return;
                }
                placeEnd();
                if (!jumping) this.initializing = false;
            };
            const refill = viewport?.resume();
            if (refill && !this.anchorId && !$wire.canLoadNewer && pageVisible()) {
                // A former live end can return inside a clipped widget. Place
                // it first, then let its marker report visibility before a
                // resync can advance the participant's read position.
                queueFrame(() => {
                    this.scrollToBottom();
                    show();
                    const sync = async () => {
                        readPosition(el);
                        if (this.followBottom && !tailVisible(el)) clippedEnd = $wire.newerId;
                        await refill();
                        if (!disposed && el.isConnected) recoverClippedEnd(() => this.loadNewerIfNeeded());
                    };
                    // Intersection delivery can take more than one frame.
                    if (reobserveTail && pageVisible()) {
                        afterIntersection = sync;
                        reobserveTail();
                    } else queueFrame(sync);
                });
            } else {
                placingHiddenEnd = !!refill && !this.anchorId && resumeLiveEnd && !$wire.canLoadNewer && $wire.anchorId == null;
                if (refill) queueMicrotask(refill);
                if (this.anchorId) this.queuePrependRestore();
                else endDue = true;
                queueFrame(show);
            }
            // A hidden tab has no frames, and an area without height has no end.
            revealTimer = setTimeout(() => {
                if (pageVisible()) placeEnd();
                settled = true;
                this.initializing = false;
                this.fillViewport();
            }, 220);
        },

        readPosition(container: HTMLElement) {
            // The browser may still be throttling the initial timer on
            // visibilitychange. Place the old end before reconnect runs.
            // scrollToBottom still waits for the real marker to intersect.
            if (placingHiddenEnd && pageVisible() && container.clientHeight) {
                endDue = false;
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
            queueFrame(() => this.scrollToBottom(true));
        },

        // Only one edge can be in flight. The viewport and published views
        // still read the two directions separately.
        paging: null as 'older' | 'newer' | null,
        get loadingOlder(): boolean { return this.paging === 'older'; },
        get loadingNewer(): boolean { return this.paging === 'newer'; },
        canPageWithoutScroll: false,

        fillViewport() {
            if (!viewport || !settled || disposed || viewport.pagingBlocked || !el.clientHeight) return;
            const fits = el.scrollHeight - el.clientHeight <= 1;
            this.canPageWithoutScroll = fits;
            // Fill only what is on screen and only up to the window's limit, so
            // nothing in view is evicted. Ask once for each cursor.
            if (!fits || this.paging || centering || !pageVisible()) return;
            const count = Object.values($wire.loadedMessages ?? {}).reduce((total, ids) => total + ids.length, 0);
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
            if (fillRetry !== undefined || fillFailures >= 3 || disposed) return;
            fillRetry = setTimeout(() => {
                fillRetry = undefined;
                filledFrom = filledNewer = null;
                this.fillViewport();
            }, 1000 * 3 ** fillFailures++);
        },

        // First visible row, shared by both paging directions.
        anchorId: null as string | null,
        anchorOffset: 0,

        queueFrame,
        clampedByLayout,

        // A late decode can resize a row long after the page was inserted.
        // Only the current window and its scroll container need observing.
        prependResizeObserver: null as ResizeObserver | null,
        followBottom: false,

        // The template keeps the messages out of sight until they are in place.
        initializing: true,

        capturePagingAnchor() {
            // The final keyboard or kinetic step can land before its scroll
            // event. The DOM still has the old page, but the wire already has
            // the new cursor. Only capture geometry until they agree.
            if (!this.paging || !el.clientHeight || el.scrollTop === lastScrollTop ||
                el.scrollTop === clampedTop || clampedByLayout()) return;
            viewport?.scroll(el.scrollTop - lastScrollTop);
            this.captureAnchor(false);
        },

        captureAnchor(trackRead = true) {
            if (!el.clientHeight || viewport?.recovering) return;

            clampedTop = undefined;
            lastScrollTop = el.scrollTop;
            const nodes = el.querySelectorAll('[data-message-id]');
            this.followBottom = atRenderedEnd(el, nodes);
            if (trackRead) readPosition(el);
            const containerTop = el.getBoundingClientRect().top;
            const containerBottom = containerTop + el.clientHeight;

            for (const node of nodes) {
                const rect = node.getBoundingClientRect();
                if (rect.bottom >= containerTop + 1 && rect.top < containerBottom) {
                    this.anchorId = node.getAttribute('data-message-id');
                    this.anchorOffset = rect.top - containerTop;
                    return;
                }
            }

            this.anchorId = null;
            this.anchorOffset = 0;
        },

        restoreToAnchor() {
            if (!el.clientHeight || viewport?.recovering) return;
            viewport?.resize();
            if (!this.paging && recoverClippedEnd(() => this.loadNewerIfNeeded())) return;
            if (this.followBottom && !$wire.canLoadNewer) {
                this.scrollToBottom();
                return;
            }
            if (!this.anchorId) return;

            const containerTop = el.getBoundingClientRect().top;
            const node = messageRow(el, this.anchorId);
            if (!node) {
                this.captureAnchor();
                return;
            }

            const rect = node.getBoundingClientRect();
            const newOffset = rect.top - containerTop;

            // Preserve the original fractional offset across repeated width changes.
            if (Math.abs(newOffset - this.anchorOffset) > 0.5) {
                el.scrollTop += newOffset - this.anchorOffset;
            }
            lastScrollTop = el.scrollTop;
            // A shorter last row or taller viewport can expose the end without a scroll event.
            if (!this.loadingNewer && !$wire.canLoadNewer && atBottom(el)) this.captureAnchor();
        },

        queuePrependRestore() {
            if (prependRestoreQueued) return;
            prependRestoreQueued = true;

            const restore = () => {
                prependRestoreQueued = false;
                wheelPending = false;
                const forced = clampedTop;
                clampedTop = undefined;

                if (centering || this.paging) return;
                // Input can move the list in this frame before its scroll
                // event arrives. Capture that position before restoring a
                // stale anchor, unless the browser just clamped the offset.
                if (this.anchorId && el.clientHeight && el.scrollTop !== lastScrollTop &&
                    el.scrollTop !== forced && !clampedByLayout()) {
                    this.onScroll();
                    if (this.paging) return;
                }
                const previous = lastScrollTop;
                this.restoreToAnchor();
                if (this.followBottom && previous !== lastScrollTop) {
                    resizedEnd = lastScrollTop;
                    queueFrame(() => { resizedEnd = undefined; });
                }
                this.fillViewport();
            };
            queueFrame(() => {
                // A write can cancel an asynchronous wheel scroll before
                // its first movement. A nested scroller may also consume
                // the wheel, so never defer the same restore twice.
                if (wheelPending && el.scrollTop === lastScrollTop) queueFrame(restore);
                else restore();
            });
        },

        stopPrependResizeObserver() {
            this.prependResizeObserver?.disconnect();
            this.prependResizeObserver = null;
            observedRows.clear();
            prependRestoreQueued = false;
            this.anchorId = null;
            this.anchorOffset = 0;
        },

        observePrependedMessageResizes() {
            if (disposed || !('ResizeObserver' in window)) return;
            let observer = this.prependResizeObserver;
            if (!observer) {
                this.prependResizeObserver = observer = new ResizeObserver(() => this.queuePrependRestore());
                observer.observe(el);
            }
            for (const node of observedRows) {
                if (node.parentElement !== el) {
                    observer.unobserve(node);
                    observedRows.delete(node);
                }
            }
            for (const node of el.children) {
                if (observedRows.has(node)) continue;
                observedRows.add(node);
                observer.observe(node, { box: 'border-box' });
            }
        },

        restoreAfterOlderLoaded() {
            if (!pendingPrependRestore) return;
            pendingPrependRestore = false;
            queueFrame(() => {
                this.restoreToAnchor();

                queueFrame(() => {
                    this.restoreToAnchor();
                    this.observePrependedMessageResizes();
                    this.paging = null;
                    this.fillViewport();
                });
            });
        },

        isNearTop() {
            return el.scrollTop <= 10 && !this.loadingOlder && !pendingPrependRestore;
        },

        isNearBottom() {
            return fromEnd(el) <= 30 && !this.loadingNewer;
        },

        async loadOlderWithStableScroll() {
            if (viewport?.pagingBlocked || this.paging || pendingPrependRestore) return;
            if (!$wire.canLoadOlder) return;

            jumpSeq++;
            requestedEdge = $wire.olderId;
            this.paging = 'older';
            this.captureAnchor();
            pendingPrependRestore = true;

            try {
                await $wire.loadOlder();

                // Hydration may have removed the older cursor before the call.
                this.restoreAfterOlderLoaded();
                fillFailures = 0;
            } catch (error) {
                pendingPrependRestore = false;
                this.paging = null;
                this.captureAnchor();
                this.retryFill();
            }
        },

        loadNewerIfNeeded() {
            if (viewport?.pagingBlocked || this.paging || pendingPrependRestore) return;
            if (!$wire.canLoadNewer) return;

            // Appending can now remove rows above the viewport.
            this.captureAnchor();
            requestedEdge = $wire.newerId;
            this.paging = 'newer';

            const finish = () => {
                this.restoreToAnchor();
                this.paging = null;
                // The awaited row may have been deleted. In that case the
                // end is already visible and there is no new scroll event.
                if (!$wire.canLoadNewer) this.captureAnchor();
                this.observePrependedMessageResizes();
                this.fillViewport();
            };
            return $wire.loadNewer().then(() => queueFrame(() => {
                fillFailures = 0;
                // A composer or a host can still resize in the first frame.
                // Keep the old anchor until the new end has its final geometry.
                if (!$wire.canLoadNewer && requestedEdge !== $wire.newerId) queueFrame(finish);
                else finish();
            }), () => {
                this.paging = null;
                this.retryFill();
            });
        },

        stopJump() {
            if (!moving) return;
            moving = centering = false;
            jumpSeq++;
            this.captureAnchor();
        },

        // Intermediate animation frames are not paging gestures. Keep the
        // destination live across resizes and only acknowledge the final view.
        moveTo(destination: () => number, animate: boolean) {
            // A synchronous resize correction must not supersede pending input.
            const seq = animate || moving ? ++jumpSeq : jumpSeq;
            const target = () => Math.max(0, Math.min(destination(), el.scrollHeight - el.clientHeight));
            const end = target();
            const distance = end - el.scrollTop;
            const smooth = animate && el.clientHeight > 0 && Math.abs(distance) > 2 &&
                !this.paging && pageVisible() &&
                scrollBehavior() === 'smooth';
            const finish = () => {
                if (moving) moving = centering = false;
                el.scrollTop = destination();
                lastScrollTop = el.scrollTop;
                if (el.clientHeight) this.captureAnchor();
                else readPosition(el);
            };
            if (!smooth) return finish();

            // A distant search hit may have replaced the whole mounted band.
            // Animate the approach inside it, without panning across empty spacers.
            const travel = Math.min(Math.abs(distance), el.clientHeight * 0.75);
            const from = end - Math.sign(distance) * travel;
            const duration = Math.min(290, 145 + travel * 0.25);
            const start = performance.now();
            moving = centering = true;
            const step = () => {
                if (seq !== jumpSeq) return;
                if (el.scrollTop !== lastScrollTop) return this.onScroll();
                const time = (performance.now() - start) / duration;
                if (time >= 1 || !pageVisible()) return finish();
                el.scrollTop = from + (target() - from) * (1 - (1 - time) ** 3);
                lastScrollTop = el.scrollTop;
                queueFrame(step);
            };
            lastScrollTop = el.scrollTop;
            step();
        },

        scrollToMessageCenter(id: Id) {
            viewport?.reveal(id);

            const node = messageRow(el, id);
            if (!node) return false;

            this.moveTo(() => {
                if (node.isConnected === false) return el.scrollTop;
                const rect = node.getBoundingClientRect();
                return el.scrollTop + rect.top - el.getBoundingClientRect().top + (rect.height - el.clientHeight) / 2;
            }, true);

            if (this.quoteTarget?.id === String(id)) {
                const clear = markQuote(node, this.quoteTarget);
                this.quoteTarget = undefined;
                if (clear) {
                    const done = () => {
                        clearTimeout(timer);
                        quoteClears.delete(done);
                        clear();
                    };
                    const timer = setTimeout(done, 2000);
                    quoteClears.add(done);
                }
            }

            node.classList.add(...marked);
            clearTimeout(highlights.get(node));
            highlights.set(node, setTimeout(() => {
                highlights.delete(node);
                node.classList.remove(...marked);
            }, 1200));

            return true;
        },

        scrollToMessageCenterWithRetry(id: Id, tries = 40) {
            this.stopJump();
            endDue = false;
            jumpSeq++;
            centering = true;
            const seq = jumpSeq;

            const tick = () => {
                if (seq !== jumpSeq) return;

                // After the first attempt a scroll can cancel retries even
                // at an edge, just as it can anywhere in the list.
                centering = false;
                if (this.scrollToMessageCenter(id) || tries <= 0) return;

                tries--;
                queueFrame(tick);
            };

            queueFrame(tick);
        },

        scrollToBottom(animate = false) {
            if (viewport?.recovering) return;
            if ($wire.newerId != null) viewport?.reveal($wire.newerId);
            this.moveTo(() => el.scrollHeight, animate);
        },

        queueLocalTimeUpdate() {
            if (localTimeUpdateScheduled) return;

            localTimeUpdateScheduled = true;
            queueFrame(() => {
                localTimeUpdateScheduled = false;
                this.localizeChatTimes();
                // These synchronous label writes would schedule the same scan again.
                localTimeObserver?.takeRecords();
            });
        },

        localizeChatTimes() {
            return localizeChatTimes(el);
        },

        destroy() {
            disposed = true;
            confirmingTail = false;
            this.stopPress();
            clearTimeout(revealTimer);
            frames.forEach(frame => cancelAnimationFrame(frame));
            frames.clear();
            // The page can be kept for Back: no row may return still marked.
            highlights.forEach((timer, node) => {
                clearTimeout(timer);
                node.classList.remove(...marked);
            });
            highlights.clear();
            quoteClears.forEach(done => done());
            localTimeObserver?.disconnect();
            viewport?.destroy();
            stopTailObserver?.();
            afterIntersection = undefined;
            observedTail = null;
            stopTailObserver = undefined;
            clearTimeout(fillRetry);
            this.stopPrependResizeObserver();
        },

        onWheel(event: WheelEvent) {
            const seq = ++wheelSeq;
            if (!event.deltaY || event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            this.stopJump();
            this.pageWithoutScroll(event.deltaY);
            if (prependRestoreQueued) wheelPending = true;

            // WebKit can deliver a wheel after a clamp has already canceled
            // the native movement. Only consider an upward pixel gesture at
            // the live end in that layout frame. Leave nested scroll areas,
            // keyboard controls and line/page scrolling to the browser.
            if (!event.isTrusted || event.deltaMode !== 0 || event.deltaY > -1 || Math.abs(event.deltaX) > -event.deltaY ||
                !this.followBottom || $wire.canLoadNewer || this.paging || centering) return;
            const top = el.scrollTop;
            if (top < 1 || (resizedEnd !== top && !clampedByLayout()) || !atBottom(el)) return;
            for (let node = event.target as Element | null; node && node !== el; node = node.parentElement) {
                if (!node.matches || node.matches('textarea, select, input, [contenteditable]') ||
                    (node.scrollHeight > node.clientHeight + 1 && getComputedStyle(node).overflowY !== 'visible')) return;
            }
            const jump = jumpSeq;
            const tail = $wire.newerId;
            queueFrame(() => queueFrame(() => {
                if (seq !== wheelSeq || jump !== jumpSeq || event.defaultPrevented || !pageVisible() ||
                    !this.followBottom || $wire.canLoadNewer || tail !== $wire.newerId || el.scrollTop !== top || !atBottom(el)) return;
                el.scrollTop += event.deltaY;
            }));
        },

        onScroll() {
            if (viewport?.recovering) return;

            const currentTop = el.scrollTop;
            if (currentTop === lastScrollTop) return;
            if (moving) {
                moving = centering = false;
                jumpSeq++;
            }
            // While the request is in flight, the reader may still move.
            // After the cursor changes, ignore any clamp caused by the morph.
            if ((this.loadingOlder && requestedEdge !== $wire.olderId) ||
                (this.loadingNewer && requestedEdge !== $wire.newerId)) return;
            // After text rewraps, a browser scroll event can arrive before
            // ResizeObserver. Preserve the old row only at the forced limit.
            if (this.anchorId && clampedByLayout()) {
                // The container can shrink back before the queued frame.
                clampedTop = currentTop;
                this.queuePrependRestore();
                return;
            }
            // WebKit can clamp to an intermediate height while a shorter
            // jump window is being inserted. The old offset no longer fits.
            const bottom = el.scrollHeight - el.clientHeight;
            if (centering && (currentTop <= 1 || Math.abs(currentTop - bottom) <= 1 || lastScrollTop > bottom + 1)) return;
            if (placingHiddenEnd) {
                endDue = false;
                resumeLiveEnd = false;
                placingHiddenEnd = false;
            }
            centering = false;
            jumpSeq++;
            const movement = currentTop - lastScrollTop;
            viewport?.scroll(movement);
            lastScrollTop = el.scrollTop;
            this.captureAnchor();

            // A short scroll range can be inside both thresholds at once.
            if (movement < 0 && this.isNearTop()) this.loadOlderWithStableScroll();
            if (movement > 0 && this.isNearBottom()) this.loadNewerIfNeeded();
        },
    });
}
