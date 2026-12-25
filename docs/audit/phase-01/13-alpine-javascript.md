# 13. Alpine.js and JavaScript

Commit `b7e36f4`. Views are under `resources/views`.

## Who loads what

| Piece | Loaded by | Note |
|---|---|---|
| Alpine and its plugins (`x-anchor`, `x-intersect`) | Livewire (`@livewireScripts`, `layouts/app.blade.php`) | the package ships no Alpine bundle |
| Echo / Pusher client | the host (`window.Echo`); demo: `resources/js/app.js` (not distributed) | |
| Component factories `ChatWidget`, `ChatDrawer`, chats drawer, `Alpine.data('attachments')` | `@script` in their views | |
| `WirechatModal` | inline `<script>` in `livewire/modals/modal.blade.php:3` | rendered by `@wirechatAssets` |
| `wirechatLive` | `@assets` in `components/live.blade.php:5` | `??=` guarded |
| Notification listener | inline script from `WirechatServiceProvider::renderAssets()` (`src/WirechatServiceProvider.php:414-535`) | only with `webPushNotifications()` |
| Emoji picker | `dist/emoji/picker.js`, injected once by `chat.blade.php` `loadEmojiPicker()` | skipped if the element is already defined |
| Service worker | stub published by `wirechat:setup-notifications` | |

## Registrations and cleanup

| Where | Registration | Target | Removed by | Status |
|---|---|---|---|---|
| `chat/chat.blade.php:43-50` | `online`, `visibilitychange`, connector status, 250 ms timer | window, document, connection | `destroy()` | VERIFIED |
| `components/live.blade.php:19-108` | channel `listen`, `visibilitychange`, `focusout`, connection `connected`, throttle timer | channel, document, root, connection | `stops[]` in `destroy()` (`stopListening`, not `leave`) | VERIFIED |
| `chat/drawer.blade.php:259-270` | two `Livewire.on` | Livewire | `destroy()` | VERIFIED |
| `chats/drawer.blade.php:242-250` | two `Livewire.on` | Livewire | `destroy()` | STATIC_ANALYSIS_ONLY |
| `modals/modal.blade.php:156-175` | two `Livewire.on` | Livewire | `destroy()` | STATIC_ANALYSIS_ONLY |
| `widgets/wire-chat.blade.php:172-183` | two `Livewire.on` | Livewire | `destroy()` | VERIFIED |
| `widgets/wire-chat.blade.php:208-222` | `open-chat`, `close-chat`, `keydown.escape` (`.window`) | window | Alpine | VERIFIED |
| `widgets/wire-chat.blade.php:111-154` | 300 ms timers (switch, reset) | - | never cancelled (WC-JS-004) | FAILED |
| `chat/drawer.blade.php:173,215` | 300 ms timers | - | only the transition timer is cleared | STATIC_ANALYSIS_ONLY |
| `chat/partials/body.blade.php:290` | `MutationObserver` (timestamps) | message list | `destroy()` | VERIFIED |
| `chat/partials/body.blade.php:119-136` | `ResizeObserver` + timer after prepend | messages | `stopPrependResizeObserver()` | STATIC_ANALYSIS_ONLY |
| `chat/partials/body.blade.php:306-315` | `scroll-bottom`, `scroll-to-message`, `older-loaded` | window | Alpine | VERIFIED |
| `chats/chats.blade.php:35-38` | `livewire:navigated.document`, `open-chat`, `chat-opened`, `chat-closed` | document, window | Alpine | VERIFIED |
| `chats/chats.blade.php:9-70` | scroll retry and pending-open timers | - | not cancelled; short, bounded | STATIC_ANALYSIS_ONLY |
| `chats/partials/list.blade.php:38-39` | `chat-opened.window`, `chat-closed.window` on every row | window | Alpine (WC-JS-007; growth with Load more inferred, not measured) | MEASURED (10 rows) |
| `chat/partials/footer.blade.php:464-467` | `emoji-click` on `document.querySelector('emoji-picker')` | first picker in the document | with the element | STATIC_ANALYSIS_ONLY |
| `components/tooltip.blade.php:19,54` | `touchstart` | document | `destroy()` | STATIC_ANALYSIS_ONLY (component unused) |
| `components/toast.blade.php:12-27` | interval | - | `clearInterval` in `destroy()` | STATIC_ANALYSIS_ONLY |
| `components/popover.blade.php:34` | `resize.window` | window | Alpine | STATIC_ANALYSIS_ONLY |
| `layouts/app.blade.php:27,32` | `prefers-color-scheme` change, `livewire:navigated` | media query, document | page lifetime, registered once in `<head>` | STATIC_ANALYSIS_ONLY |
| `WirechatServiceProvider.php:456` | participant channel `listen` | channel | never; guarded per panel and user (`:431-432,479`) | STATIC_ANALYSIS_ONLY |

Livewire Echo listeners declared in PHP: `src/Livewire/Chat/Chat.php:163-236`, `src/Livewire/Chats/Chats.php:100-119`, `src/Livewire/Chats/Requests.php:61-75`.

`$dispatch` vs `Livewire.on`: every event consumed by `Livewire.on` is sent through `wire:click="$dispatch(...)"`, `Livewire.dispatch` or PHP; no violation of the AGENTS.md rule found. VERIFIED (grep)

## Measurements (headless Chromium; `evidence/F-leak.mjs`, `F-listener-counts.json`)

In the `F-leak` and `F-channels` runs the private Reverb server rejected the page origin, so the socket was disconnected: channel counts there are client-side channel objects. Real server subscriptions were confirmed in `F-echo-reconnect.mjs` after allowing the origin. Switch counts are clicks; completion of each navigation was not asserted (the URL can lag a click).

Listeners are counted on window, document, html, body and media queries; `{once}` self-removal is not tracked.

| Scenario | Before | After | Verdict |
|---|---|---|---|
| Full page, 20 clicks alternating two chats | 224 listeners, 12 observers | 224, 12 | no growth |
| Widget, 10 open/close cycles (closed state) | 109, 4 | 109, 4 | no growth |
| Widget, 10 chat switches, then close | 109 | 109 | no growth |
| `wire:navigate` away and back, 5 times | 96 (first load) | 109, equal to the closed state after first use | no growth (extra Playwright hooks excluded) |
| 10 chat rows clicked in one session | 2 channel objects | 11 channel objects, 9 without any listener | grows (WC-JS-001) |
| Connected socket, 5 chats opened | - | 4 left channels still subscribed with 0 listeners | confirms WC-JS-001 |
| Load older, 10 to 70 messages | 366 listeners, 19 observers, 690 nodes | 1626, 149, 2610 | +21 listeners, +2 observers, +32 nodes per message (WC-JS-003) |

Reconnect (`F-echo-reconnect.mjs`): stopping and restarting Reverb led to one request with `syncLiveState` + `resyncConversation` and one `__dispatch`; the socket returned to `connected`. VERIFIED for one open chat; multi-tab and long outages NOT_TESTED. A `window` `online` event alone also triggers a resync.

## Defects seen in the browser

- Intermittent: clicking a chat in the full-page list sometimes throws 21 page errors (`conversationID is not defined`, `loaded is not defined`, `Illegal invocation` on `open`), as if list markup is evaluated without its `x-data` scope during `wire:navigate`. Seen with and without instrumentation, in several runs, not in every run (1 of 3 in `F-navigate-errors.mjs`). Root cause not identified; overlapping navigations (a click before the previous page swap finished) are one hypothesis. (WC-JS-002)
- Widget: opening a chat within about 150 ms of closing one can leave the widget empty; a second click recovers. The pending 300 ms reset is not cancelled. Page errors reading `classList` of undefined appeared in the same runs; their source was not isolated. (WC-JS-004, `F-widget-reopen-race.mjs`)

## Other static observations

- `keydown.escape.stop.window` on the widget (`widgets/wire-chat.blade.php:215`) reacts to Escape pressed anywhere on the host page. STATIC_ANALYSIS_ONLY
- Notification script calls `Echo.private` without checking `window.Echo` and asks for notification permission from a broadcast callback, not from a user action (WC-JS-005).
- The service worker keeps its client map in memory (WC-JS-006).
- `resources/js/sw.js` holds only the text `existing sw.js content` (not distributed, WC-JS-008).

## Strengths

- Every `Livewire.on` subscription is stored and released; shared Echo channels remove only their own listener.
- Full-page and widget switching showed no listener, timer or observer leak.
- Reconnect resynchronises state, holds work while the tab is hidden or the user types (`live.blade.php:80-101`).
- Events that arrived while offline are recovered by a resync rather than replay.

## Recommendations

1. Leave a conversation channel when its last listener is gone (Phase 15).
2. Reproduce and fix the navigate errors with a browser test before touching the chat list (Phase 24).
3. Create message menus and reaction pickers on demand; use one `wire:loading` scope per message (Phase 11/27).
4. Keep the reset timers' ids and clear them on reopen (Phase 24).
