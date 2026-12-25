# 26. UI, UX and accessibility

Commit `b7e36f4`. Headless Chromium on a private copy with synthetic data (44 users, 196 messages, long unbroken names, Arabic text). Scripts: `evidence/F-a11y.mjs` (`F-axe.json`), `F-kbd.mjs`, `F-dom.mjs`, `F-seed.php`. The widget page was a test page written for the audit; it has no theme script, so widget "dark" runs are effectively light. Screen readers, real devices, Firefox, Safari, zoom/reflow at 400%, the invite page, attachments, settings and group-management dialogs, a widget in real dark mode: NOT_TESTED.

## axe-core (WCAG 2.x A/AA + best practice)

20 scans: 1280x800 and 375x812, light and dark, full-page list/group/private and widget list/chat.

| Rule | Impact | Pages | Cause |
|---|---|---|---|
| `landmark-no-duplicate-main`, `landmark-main-is-top-level`, `landmark-unique` | moderate | 20/20 | layout `<main>` wraps further `<main>` elements |
| `heading-order` | moderate | 14/20 | list preview uses `h6` |
| `page-has-heading-one` | moderate | 12/20 | no `h1` |

No serious or critical violation and no contrast or accessible-name violation was reported on the scanned states; axe `incomplete` results were not recorded. MEASURED

## Keyboard and focus (manual script; VERIFIED on desktop)

| Check | Result |
|---|---|
| Tab through list header, search, chat rows | reachable, rows are links; "New chat" shows no focus indicator |
| New-chat modal | focus to search, 20 Tabs stay inside, `aria-modal="true"`, Escape closes and returns focus to the trigger |
| Group info drawer | focus to Close, 25 Tabs stay inside, Escape closes and returns focus; `role="dialog"` without `aria-modal` |
| Opening a chat | focus to the message field |
| Header menu | Tab moves through the items and then out into the messages |
| Message actions | real buttons; hidden with opacity, shown on hover, focus-within and touch devices |

## Screen-reader and motion

- Live regions: the toast and two `status` spinners. The message list has no `role="log"`/`aria-live`, so incoming messages are not announced (WC-A11Y-002).
- No `prefers-reduced-motion` or `motion-reduce` handling in views or `app.scss` (WC-A11Y-004).
- Reply and message-action buttons measure 16x16 and 20x20 px. Their spacing appears to satisfy the WCAG 2.5.8 spacing exception (axe reported no target-size violation); below the 44 px touch guidance.

## Layout

- No element passed the viewport edge in the 20 scanned states; long unbroken names truncate in list and header. MEASURED
- At 375 px, in the group chat, the bubble with a long sender name is 7 px narrower than its content: name, text row and time stick out of its right side (245 px bubble; `evidence/F-bubble-overflow.mjs`, `.json`, `F-bubble-overflow-375.png`). Not seen at 1280 px. MEASURED (WC-A11Y-005)
- A 400-character unbroken message and a long unbroken URL wrap inside their bubbles at 375 and 1280 px; Arabic messages do not overflow. MEASURED
- Mobile shows reply and menu buttons permanently beside each bubble.
- DOM size: 283 nodes (list, 10 rows), 690 with 10 messages, 2610 with 70 messages; no virtualization (documents 13, WC-JS-003). MEASURED

## Strengths

- Dialogs trap and restore focus, close on Escape and are labelled by their titles.
- Icon buttons have translated names; the toast is announced.
- No contrast violation reported in either theme on the scanned states; no page-level horizontal overflow.

## Recommendations

1. Add `focus-visible` rings to the controls in WC-A11Y-001 and the range sliders (Phase 30).
2. Mark the message list as a log and test with a screen reader; avoid announcing history loads (Phase 30).
3. Keep one `main`, add a page heading, fix the preview heading level (WC-A11Y-003, Phase 30).
4. Respect reduced motion (Phase 28).
