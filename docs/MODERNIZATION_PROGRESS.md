# Modernization progress

Commits from `git log e51abd5..`, preceded by the Livewire 4 commit `9fcf1f0`.
The docs commit that last changed this file is not in the table.

| Commit | Change |
|---|---|
| `9fcf1f0` | refactor: move Livewire components to Livewire 4 idioms |
| `d914691` | fix(security): enforce chat rules on the server |
| `5906d21` | refactor!: move the demo application from workbench/ to the repository root |
| `a2c8c21` | fix(security): ask the group policy for invites and join requests; gate group deletion |
| `1c96793` | test(perf): add a repeatable request measurement script and its baseline |
| `dd13ab8` | perf: stop queries and model loads from growing with loaded days and members |
| `f8bb48a` | perf: add an additive migration with indexes the queries use |
| `6612284` | docs: add the performance report |
| `379c38b` | fix(security): ask the group policy before offering the invite link to new members |
| `7d8025a` | docs: correct the index and authorization notes |
| `076312d` | fix(ui): repair sliders, listeners, keyboard send and message grouping |
| `6865fd5` | fix(a11y): make the chat operable by keyboard and name its controls |
| `78ef3eb` | fix(i18n): translate the strings that were written into views and components |
| `f4b9054` | fix: resolve @wirechatAssets and @wirechatStyles when the page is rendered |
| `ce5025c` | refactor(views): prepare the variables of the partials in view composers |
| `101c2ef` | refactor(views): pass view data from render() instead of @php blocks |
| `1243ceb` | refactor(views): remove the last @php blocks from the components |
| `c8b5776` | refactor(views): extract the repeated markup into components |
| `022ceff` | fix(css): replace declarations built on variables that do not exist |
| `0031913` | fix(ui): close modals and chat-list drawers from their buttons again |
| `f0be59c` | docs: record the front-end modernization pass |
| `e193abd` | docs: correct the utility count, CSS size and button props |
| `682940e` | refactor(demo): move the sign-in page PHP into view composers |
| `f19fe89` | fix(demo): keep the demo switched on after config:cache |
| `6ed8576` | fix(ui): keep the chat drawer open when the chat renders again |
| `fb8411e` | fix(views): give a host's render() override the view data again |

## State of this pass (from `f4b9054`)

- [x] Directives resolved per request
- [x] No `@php` in `resources/views` or `resources/demo/views`
- [x] Repeated markup extracted
- [x] Dead CSS variables removed
- [x] Documentation and re-measurement
- [x] Browser check; it found the dead close buttons fixed in the last commit
- [ ] Islands: not adopted, see the plan

## Follow-up checks (2026-12-25, after `682940e`)

**Demo caches.** With `config:cache`, `route:cache` and `view:cache` on, `scripts/verify-preview.sh` passed. All three were cleared before the tests.

**Host application probes.** Run on `f4b9054` and on the current code in separate clones.

- A subclass with its own `render()` returning the package view: all 8 components could fail on an undefined variable before `fb8411e` (six on opening, add members and new group once search results were listed); the first eight probes passed on `f4b9054`, and all pass after the fix (`tests/Feature/HostOverrideTest.php`).
- A variable passed by a published view to `@include` of a partial: a composer replaces it. Only customised partials that read or default it are affected; documented as breaking in `CHANGELOG.md`.

**Click-through** at https://wirechat.test, headless Chrome, mouse and keyboard events, one session per user. Database and uploads were backed up and restored afterwards (row counts, file hashes and the database dump match).

- Full page: open a chat from the list, send by Enter and by button, reply, emoji from the picker, image and text file through the file chooser, edit and cancel an edit, add and remove a reaction, delete for everyone (cancel, then confirm), delete for me, load older by scrolling, chat list search.
- Group: create, rename and describe, two permissions (kept after reload), add and remove a member, an additional invite link, both close buttons of the join dialog, join and post.
- Widget (temporary route, removed): open a chat, send, reply, open the chat info drawer and close it with its button and with Escape.
- Two sessions: a message arrived without a reload, and an open info drawer stayed open. `scripts/verify-realtime.php` passed.
- Found and fixed: the full-page info drawer closed on every new message and when the group name was saved (also present on `f4b9054`).
- Not clicked: clear, delete, exit and delete group; make, dismiss and ban member; approve and reject join requests; the join dialog with approval on; accept and reject message requests; reset, revoke and send an invite link; group photo; download and copy; the like button; settings switches; creating a private chat; submitting register and password reset; in the widget: attachments, emoji and group screens; touch devices and other browsers.

**Horizontal overflow**, scripted, at 320, 375, 390, 430, 768, 1024, 1280, 1440 and 1920 px, on the sign-in pages, chat list, chats, menus, drawers, dialogs, invite page and widget: no findings. A 2000 px probe element was reported both on the page and inside a clipping box. The emoji picker was not measured below 640 px, where its button is hidden by design.

**Contrast**, scripted, text and placeholders visible in the viewport, at 390 and 1280 px, light and dark. Not measured: icons, the emoji picker's own content, anything scrolled out of view. No colours were changed.

| Scheme | Colours | Ratio (needs 4.5) | Where |
|---|---|---|---|
| light | `#9f9fa9` on `#fafafa` | 2.51 | requests drawer: tab count and `Pending` |
| light | `#2b7fff` on `#f4f4f5` / `#ffffff` | 3.42 / 3.76 | sender name, `Group Permissions`, `Reset Link` |
| light | `#ffffff` on `#2b7fff` | 3.76 | primary buttons and badges |
| light | `#fb2c36` on `#ffffff` | 3.81 | `Delete Chat`, `Delete Group` |
| light | `#71717b` / `#6a7282` on `#f4f4f5` | 4.39 / 4.40 | list previews, times, search placeholder |
| dark | `#6a7282` on `#27272a` / `#18181b` | 3.08 / 3.66 | search and dialog placeholders |
| dark | `#71717b` on `#18181b` | 3.67 | requests drawer: tab count and `Pending` |
| dark | `#ffffff` on `#2b7fff` | 3.76 | primary buttons and badges |

The script also flagged the `TXT` label of a file attachment; it is drawn over an SVG icon, which the script cannot see as its background.
