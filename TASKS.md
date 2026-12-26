# Project task register

## Request history

- Initial request: install https://github.com/wirechat/wirechat?ref=BestOfLaravel.com here and use SQLite.
- Follow-up: provide a URL where the result can be viewed.
- Follow-up: add realtime broadcasting, using only PHP on the server (Laravel Reverb).
- Follow-up: message requests for safer first contact.
- Follow-up: group chats with invitations and join requests (already in the package; switched on in the demo).
- Follow-up: fix every finding of the security audit.
- Follow-up: support only Laravel 13 and rewrite the code for PHP 8.6 (behaviour unchanged).
- Follow-up: move all CSS files to SCSS and delete the CSS.
- Follow-up: design and add an own logo.
- Follow-up: add icons everywhere on the login, registration and password forms.
- Follow-up: align all objects (findings of the alignment audit).
- Follow-up: fully and completely update the Livewire code (Livewire 4 idioms).
- Follow-up: remove all CDNs, use only node_modules, so the system updates and runs offline on an own server.
- Follow-up: move everything out of `workbench/` into the repository root.
- Follow-up: fail permanent errors in queued work at once and retry temporary ones (`FailOnException`, https://laravel-news.com/laravel-fail-queued-notifications).
- Follow-up: use the Form Request model helpers (https://laravel-news.com/laravel-form-request-model-helpers).
- 2026-12-26 — “objedini resources/app/lang v /lang”, “perenesi vsio iz /resources/app v /app”, “perenesi vsio iz /src v /app i udali /src” (repeated), “prodolzaj drugije vse raboty”.
- 2026-12-26 — “sdelaj pravilo nikogda ne sozdavat novye branchs i worktreees”.
- 2026-12-26 — “WIRECHAT — PHASE 06 / ELOQUENT ORM & DATABASE PERFORMANCE”. Implement measured ORM improvements against the actual working tree, keep package compatibility and prepare evidence for Phase 07.
- 2026-12-26 — “dobav esio 20 jazikov, i sdelaj vybor jazikov tolko cerex dropdown, gde budut v spiske dropdown flag strany i nativnoje nazvanije jazika”.

- 2026-12-26 — Database follow-up to `58c9b821`. Rebuild the current schema, diagnose the 200,000-message SQLite rollback, check ownership of host indexes, measure overlaps and verify UUID, polymorphic and foreign-key behavior. Keep the v0.6.0 and Phase 01 results in their original context.

- 2026-12-26 — “sdelaj analiz kak sdelano okno nastrojek u telegram, sdelaj plan i realiziruj”. Follow-ups “prodolzaj” twice and “prodolzaj $unlazy”.

- 2026-12-26 — “prodolzaj $unlazy”. Continue the settings work. The next step chosen for the application is editing the profile photo alongside the name.

- 2026-12-26 — “WIRECHAT — PHASE 07 / DATABASE MIGRATIONS, INDEXES & QUERY OPTIMIZATION”. Implement and independently verify justified schema, query and migration improvements against the actual checkout. Preserve existing published files, consumer objects, package APIs, data and Phase 01–06 evidence.
- 2026-12-26 — “prodolzaj $unlazy”. Continue Phase 07 under the same acceptance criteria, including native scale controls, failure investigation and independent verification.

## Continuation of language selection and Phase 06 (2026-12-26)

- Request. “prodolzaj”. Continue the dropdown and database work. The previous report identified limits around keyboard input, scoped totals on long histories and MariaDB repeatable reads.
- [ ] Reproduce language selection with regional defaults, invalid preferences and separate sessions. Check the original 26 locales, date and emoji strings and keyboard input in the actual native dropdown.
- [ ] Measure exact visible counts on large generated histories. Compare any candidate with the complete existing visibility rules including missing or mismatched authors, pending requests, clear times, personal deletes and host overrides. Keep the public count exact.
- [ ] Recheck driver behavior, controls and tests without changing a host database, schema, dependencies, transaction isolation or Git tracking rules. Update the guides with the scope, verified results and limitations.

## Phase 07 acceptance

- [ ] Verify the actual checkout, isolation and baseline. Reconstruct physical package tables, columns, keys, constraints, index overlap and migration order separately from the root application.
- [ ] Capture fresh plans, deterministic scale profiles through one million messages where feasible, comparable request timings, index write and storage costs. Keep only changes backed by representative evidence.
- [ ] Exercise installation, repeated publishing, supported upgrades, custom schemas, ownership collisions, partial completion, rollback and reapplication on generated fixtures. Investigate SQLite teardown and concurrent writers.
- [ ] Preserve visibility, unread agreement, history and latest-message order, prefixes, polymorphic users, UUIDs, custom connections and existing integrity behavior. Check available engines separately.
- [ ] Add regression checks, run the focused and complete quality gates, reconcile the Phase 07 evidence, and document deployment, recovery, known limitations and remaining work.

## Telegram-inspired settings acceptance

- [x] Compare the official Telegram Desktop and Web interfaces and record a Wirechat-specific design and implementation plan before editing the interface.
- [x] Implement a coherent profile, searchable settings and nested pages, preserving notification and privacy controls, panel access, language dropdown and logout.
- [x] Provide an application-only name editor and a persistent system, light or dark appearance choice on supported layouts. Keep account data and host theming isolated.
- [x] Verify desktop, phone and embedded widget layout, search, keyboard navigation and return focus, saving, localization, package boundaries and build. Update the guides with verified behavior and remaining limitations.

### Settings results (2026-12-26)

The [settings guide](docs/SETTINGS.md) records the analysis of Telegram Desktop and Web A, the implementation plan and the integration details. On the local [chat page](https://wirechat.test/test), use the menu above the chat list and choose Settings.

- The desktop dialog, full-screen phone view and embedded widget use the same search and navigation. Search reaches five notification switches and two privacy options. Back restores the query and keyboard focus. A resize with a conversation open leaves the dialog accessible and preserves the message draft.
- The application provides verified account name editing, a read-only email, an appearance preference for this browser, the existing flag dropdown and logout. Widgets inherit the host theme. Package views retain polymorphic accessors and support custom render methods. The list, requests and conversation omit Echo subscriptions on panels with broadcasting off.
- The 19 focused settings cases passed with 288 assertions. The complete Pest run passed 2,032 tests with 22,541 assertions. The legacy UUID attachment case in ConversationTest remains explicitly skipped. The transaction case used a fresh socket-only MariaDB 11.8.9 instance with innodb_snapshot_isolation disabled for that process. The application database was untouched by the write tests.
- All 23 JavaScript tests, PHPStan, Pint, Composer validation and the Vite build passed. Chromium exercised the real login and settings navigation on wirechat.test. The repeatable browser check used newly seeded fixtures, including persistence, two tabs, all 26 locales at 320px, a 390px phone and a 344 × 525 widget. Manual review confirmed the revised dark dividers and wrapping. The browser checks used viewport emulation. Native mobile browsers were outside this run.

### Profile photo acceptance

- [x] Keep original files on the device. Provide a circular preview, keyboard and pointer positioning, zoom, cancellation, replacement and removal with undo before saving.
- [x] Validate the submitted image and signed-in owner. Restrict photo reads, preserve existing data on failure, and support fresh and older application schemas without changing the shipped package schema.
- [x] Check an existing conversation list in another session on its next Livewire update. Restore the fallback icon after removal and show the new photo after replacement.
- [x] Try to remove a newly replaced photo and change the name from a stale browser tab. Check that reopening the editor shows the saved profile.
- [x] Check that the name, validation error and Save remain reachable in a 320 × 280 viewport. Preserve the crop while the user corrects the name.
- [x] Check the two-account photo flow in WebKit and Firefox in addition to Chromium. Restore focus after a pointer selection and preserve the search field for keyboard navigation.
- [x] Restore focus when an incoming settings page is still hidden at the first focus attempt, including a return with Escape. Reproduce the delay on a generated browser fixture.
- [x] Start independent Chromium and WebKit fixtures together. Respect the shared Vite project lock and surface unrelated build failures.
- [x] Compare the actual JPEG responses for both users and the reopened editor. Verify that a different crop replaces the old bytes.
- [x] Delay the replacement response. Keep the superseded avatar out of the updated row and show the new photo once it arrives.
- [x] Resolve the PHPStan finding in conversation initialization. Verify that a missing conversation still returns 404 and a nonmember still receives 403.
- [x] Verify desktop, phone and widget behavior, all locales, regressions and package boundaries on generated fixtures. Update the integration guide and changelog.

### Profile photo results (2026-12-26)

- The [profile editor](docs/SETTINGS.md#profile-photos) accepts JPEG, PNG and WebP files. The browser blanks the corners and sends a 512 × 512 JPEG on Save. The email remains read-only. Files are private and available at the current versioned URL to verified application users.
- Applied only the application repair `2026_12_26_000001_add_missing_avatar_url_to_users_table` to the local SQLite site. The eight users were present before and after the migration, all with the new field null. The photo chooser opened and cancelled on [wirechat.test](https://wirechat.test/test) without saving. All profile writes used generated accounts.
- Browser checks include a second signed-in user, updates to an already open list, cancelled selections, image comparison against the crop, blank corners and rejection of obsolete links. The 320 × 480 and widget layouts keep Save outside the scrolling fields. With the two GD functions disabled, 31 profile and settings tests passed and five image-dependent cases skipped.
- Firefox exposed a focus request while the incoming section still had `display: none`. WebKit could select Close while the original result was hidden. The shared dialog now waits for layout before choosing a control and cancels that wait on navigation, close or disposal. A 180 ms delay reproduced the original issue in Chromium. The delayed browser checks now pass in all three engines. Four JavaScript regressions cover focus and cancellation.
- A second tab tried to remove a superseded photo and change the name. The editor rejected both changes, preserved the current photo and showed it on reopening. Validation at 320 × 280 kept the field, its message and Save in view while retaining the crop. These viewport checks use Playwright emulation.
- The cross-account delete-for-everyone test now authenticates the receiver again before refreshing their chat. The sender's deletion and the receiver's refresh both succeed. No access checks changed for this test.
- Chromium, WebKit and Firefox completed the two-account checks, settings navigation, phone and widget flows and all 26 languages. The concurrent Chromium and WebKit fixtures passed. Only a Vite build lock can trigger a retry, with a one-minute limit. A separate check confirmed immediate failure on an unrelated build error.
- The 47 profile and settings tests passed with 483 assertions. The security limits suite passed 20 tests, shell lifecycle passed 48 and translation and package boundary checks passed 102. All 31 JavaScript tests, PHPStan, Pint, Composer validation and the Vite build passed.
- Firefox exposed a delay between the source URL changing and the new image appearing. Holding the response reproduced the old image remaining in the row in Firefox and Chromium. Each avatar now keys its image by source URL. Chromium, Firefox and WebKit showed the placeholder until the replacement arrived. Both accounts and the reopened editor received identical JPEG bytes for the same version. The replacement bytes differed from the original, and the preview comparison still uses decoded pixels.
- Conversation initialization explicitly checks for a null lookup result. Two focused tests verified the existing 404 for a missing conversation and 403 for a nonmember. PHPStan passed the shared code after this change.
- A complete Pest run with `--parallel --processes=3 --max-batch-size=8` passed 2,397 tests with 26,755 assertions. The older UUID case in `tests/Unit/Models/ConversationTest.php` remains explicitly skipped. The database concurrency case ran on a dedicated MariaDB 11.8.9 instance using a temporary local socket. Long-running single-process attempts encountered incompatible loaded classes and newly edited views while other development was in progress.
- All 26 acceptance checks passed, including six for the settings window, 18 for profile photos and two for conversation access and static analysis. Two of those checks were visual reviews. No checks remain open or abandoned.

## Database investigation acceptance

- [x] Inspect the actual package migrations in the current worktree with integer and UUID conversations, including index definitions, child foreign keys and prefix handling.
- [x] Time index rollbacks separately from a full SQLite teardown. Isolate the slow statement on generated data with 200,000 messages, control experiments and integrity checks.
- [x] Exercise the two index migrations against pre-existing indexes with identical names or columns, including different definitions, and check what survives rollback.
- [x] Compare overlapping indexes using plans, index sizes, integrity constraints and write measurements. Do not remove indexes in a host database or change historical migrations during this investigation.
- [x] Exercise UUID conversations separately from UUID morph IDs on SQLite and available isolated server engines. Record reproducible evidence, limitations and recommendations.

### Database investigation results (2026-12-26)

The [report and measurements](docs/audit/phase-07/README.md) cover the database follow-up. Package migrations and config still match `58c9b821`. The current local SQLite catalog matched a clean integer installation in a read-only comparison. SQLite, PostgreSQL, MySQL and MariaDB each passed the integer and UUID schema round trips with 11 tables, 122 columns, 41 secondary indexes and seven covered child keys. All 32 Eloquent cases agreed on visibility, order and unread counts.

- A full SQLite rollback of 200,000 generated messages finished in 892.93 s. Dropping messages after losing the self-referencing reply lookup took 892.82 s. The last two index migrations alone took 6.30 ms in a separate trial. The third step removed the reaction table.
- The 63 SQLite ownership cases and targeted server probes confirmed that both down methods can drop same-named host indexes. Both variants of the four-index comparison were measured twice on each server. No application index or historical migration was changed.
- The upgrade guide now warns about ownership, lock timeouts, SQLite teardown, UUID limitations and unexpected index writes during the morph command preview. Runtime behavior remains unchanged. Future fixes need to protect unowned indexes, make preview read-only and address conversion scope and nullability.
- Verification passed all six investigation checks and 65 focused tests (402 assertions). A full Pest run with a disposable MySQL transaction test passed 2,002 tests (21,744 assertions). One legacy UUID test is explicitly skipped. Larastan passed for the app and audit PHP. Pint passed for the audit files. The full formatting check reported separate ORM and localization edits in progress.

## Language selection acceptance

- [x] Keep all six languages and add twenty complete locales, including account pages, mail and the package translations.
- [x] Use only a dropdown showing a country flag and native language name per option on auth screens and in chat settings. Retain the selected locale across requests and validate the allowlist.
- [x] Verify keyboard use, responsive layout, session and cookie persistence, translations, placeholders, plural forms and package publishing.

### Language selection results (2026-12-26)

The local account screens and chat settings use the same native select. All 26 options show a flag and an endonym. Added `cs`, `da`, `es`, `fi`, `hi`, `hu`, `id`, `it`, `ja`, `ko`, `lv`, `nl`, `pl`, `pt`, `ro`, `sk`, `sv`, `uk`, `vi` and `zh` with package, account and mail translations. The expanded integration run passed 103 cases with 16,918 assertions. The [language check](docs/audit/phase-06/languages.json) covered 582 interface strings per language and 21 browser scenarios. Rendered Testbench pages and local styles worked in Chromium, Firefox and WebKit at 320, 375 and 1,280 px, including password reset, email verification, chat settings and the no-script login form. The rendered upload error and single emoji insertion also passed for every locale. Arrow-key control inside the OS menu was inconclusive in headless mode. Native-speaker review remains outstanding.

## Phase 06 acceptance

- [x] Verify Testbench isolation before database work. Record a fresh baseline, account for the differences from b93676d8 and keep historical measurements intact.
- [x] Inventory models, relationships, scopes, SQL, hydration and plans. Measure repeated requests and independently scaled workloads, with no private bindings.
- [x] Implement and test justified improvements in listing, history, unread counts, participants, groups, search, requests, invitations, reactions and attachments. Preserve access checks, customization, event and transaction semantics.
- [x] Verify strict mode, partial relations, latest visible messages, cursor ties, multiple model types and query budgets in the normal suite.
- [x] Compare all benchmark scenarios, run serial and parallel Pest, Larastan, Pint and supported isolated engine checks. Record limitations, future index candidates and evidence under `docs/audit/phase-06/`. No schema, historical migration, dependency or application data changes.

### Phase 06 results (2026-12-26)

The [44 measured operations](docs/audit/phase-06/29-performance-comparison.md) used 562 → 452 SQL statements, 1,452 → 1,190 models and 1,574 → 1,341 returned rows. The [evidence verifier](docs/audit/phase-06/verify.py) reconciles the measurements, plans, hydration, repeated runs and 50 query and model limits. The expanded database directory passed 86 tests and 1,035 assertions. The [driver report](docs/audit/phase-06/30-database-compatibility.md) records 16 integer and UUID checks on SQLite, MySQL, MariaDB and PostgreSQL. A separate nested-transaction test still reproduces MariaDB error 1020 with snapshot isolation on. Phase 06 changed no schema or dependencies. Concurrent account, Phase 07 migration and Livewire work is tracked separately.

The [membership retest](docs/audit/phase-06/16-participants.md) covers the added management policies in the shared checkout. On the large fixture, refresh fell from 8 to 5 statements and 34 to 22 hydrated models after these checks were integrated. The extended engine matrix passed 874 assertions over 16 cases. The new restoration regression checks all ten IDs in order and requires the same query count across one and five days.

The [combined checkout](docs/audit/phase-06/integrated-checkout.json) first measured 414 statements after the new message restoration. Two subsequent verification runs each returned 1,337 rows with 410 SQL statements and 1,190 models, including later changes to policy checks, rendering and list-marker SQL. These results are separate from the primary comparison. The third 16-case matrix included null and tied markers, a fully read conversation and an absent membership. All 1,066 assertions passed. The full sequential run passed 2,383 tests with 26,673 assertions and two skips.

The [final four-worker run](docs/audit/phase-06/34-final-verification.md) passed 2,400 tests with 26,762 assertions and two skips. Other work added tests between these runs. The ten checked files had matching versions before and after the last run. Fresh database and lookup checks passed 92 tests with 1,087 assertions. After a separate change to the history page methods, a concrete MySQL connection guard resolved four static-analysis findings. The extended ordering and visibility matrix passed all 16 cases and 1,114 assertions. PHPStan, Larastan, Pint, Composer validation and platform checks passed. See the [Russian report](docs/audit/phase-06/REPORT.ru.md) for all 36 sections. Phase 06 is complete with the separately reproduced MariaDB concurrency limitation.

## Acceptance criteria

- [x] Check out the WireChat repository in this project directory.
- [x] Configure the local Laravel workbench to use SQLite and verify the actual connection.
- [x] Start the local preview and provide its working URL.
- [x] Record verified setup steps and any remaining work in the project guide.
- [x] Messages, deletions and the chat list update without a reload.
- [x] Demo: login, registration and password reset pages instead of the automatic sign-in.
- [x] Demo: create a group, invite by link or chat, join directly or by admin-approved request, reject a request, revoke a link.
- [x] Security audit findings fixed; the package fixes have tests in `tests/Feature/Security/`. Behaviour changes are listed in `CHANGELOG.md`.
- [x] Stylesheets are SCSS (`resources/css/app.scss`, `resources/css/application.scss`); the built rules match the former CSS build. Breaking for apps that import the old `app.css` (see `CHANGELOG.md`).
- [x] Logo in the application (`public/brand/`): chat list header, sign-in pages, favicon. The package's default look has no logo.
- [x] Icons in the sign-in forms (`app/views/auth/`).
- [x] Alignment audit fixes, including widget container queries.
- [x] Components and views reviewed against the Livewire 4 docs and upgrade guide: listeners use `#[On]`, description autosave on blur restored.
- [x] Queued jobs fail permanent errors on the first attempt and retry temporary ones; tests run a real database queue worker (`tests/Feature/Queue/`). Queued broadcast events only retry: Laravel's `BroadcastEvent` cannot be failed by `FailOnException`.
- [x] HTTP input goes through Form Requests (`app/Http/Requests`, `app/Http/Requests/Auth`); the attachment route uses `modelOrFail()`. Response codes are unchanged (`tests/Feature/Requests/`).
- [x] A signed-in non-member gets 404 for an existing attachment, the same answer as for a missing one, so ids do not show which exist (`tests/Feature/Requests/AttachmentRequestTest.php`).
- [x] Move package sources directly into `app/`, remove `src/` and retain the public PHP namespace, commands and package exports.
- [x] Merge the application's translations into `lang/` in every locale and keep the published translation set limited to the package.
- [x] Move the remaining application views into `app/views/`, remove `resources/app/` and verify authentication, the settings override and the asset build.
- [x] Record the rule against creating branches and Git worktrees in the Codex defaults and project guidance, including verification and delegated work.

## Stylesheets

- Tailwind 4 is not designed for Sass. The application entry is compiled by Sass, then by `@tailwindcss/postcss`; `@tailwindcss/vite` ignores `.scss`.
- Keep the package's `app.scss` valid as plain CSS (no Sass variables, `//` comments or `#{}`): applications import it straight from their `app.css`.

## Status

Done. The application runs at https://wirechat.test on a SQLite file.

## Shared directories and Git rules (2026-12-26)

- Use the current branch and worktree for all work, including tests, reviews, tools and delegated tasks. Never create new Git branches or worktrees. This rule is in the global Codex defaults, the project playbook and the contributor guide.
- Moved the 211 package PHP files into `app/`, 11 application templates into `app/views/` and 11 application catalogs into `lang/`. The old `src/` and `resources/app/` directories are gone. Historical entries below keep their original paths.
- Verified Composer autoloading with and without development dependencies, all 210 package symbols, 26 application classes, package helpers and four registered commands. The distribution keeps package code and 42 package translation files. Authentication catalogs, JSON and local views stay with the application.
- Verified the application settings override and all six languages. Over HTTPS, each language rendered the expected login, registration and password reset titles. The local database predates the new seed accounts. The preview passed with `WIRECHAT_CHECK_EMAIL=demo@example.test sh scripts/verify-preview.sh`. SQLite was checked in place.
- The command tests create fresh temporary application directories. Verified that Testbench removes them on teardown.
- The default Pest suite passed 1,931 tests with 9,643 assertions and two skips. The UUID attachment case is disabled in the suite and the MySQL case requires a dedicated socket. After keeping the original message request lookup and adding its builder type, the focused conversation, request and security run passed 333 tests with the same UUID skip.
- Reproduced the existing MariaDB 11.8.9 limitation [WC-COMPAT-007](docs/audit/phase-01/27-testing-baseline.md) on newly initialized socket-only databases. `MySqlConversationSnapshotTest` reports error 1020 with `innodb_snapshot_isolation=ON` and passes all six assertions with it off. No local server settings changed.
- Verified `npm run build`, both logo URLs, all 23 JavaScript tests, Composer validation, PHPStan and Pint on the affected PHP paths. Rechecked boot, command discovery, package exports and translations with configuration, route and Blade caches in an isolated temporary directory.
- Final verification covered seven layout and rule checks and four SQLite preview checks. All 11 were met, with zero unmet or abandoned. No migration or Git rule work remains.

## How it is served

- EnvKit site `wirechat` (type detected, web root `public/`, PHP 8.6.0 for this site only). The package needs PHP 8.6, Laravel 13 and Livewire 4.
- `public/index.php` boots the Laravel application in the repository root (`bootstrap/app.php`); the package and application share `app/`. No `artisan serve` process or port under EnvKit.
- `.env` (git-ignored, template `.env.example`) holds the application settings and key. The tests do not load it.
- The local application uses `database/database.sqlite` (git-ignored). Public uploads use `storage/app/public`. Managed profile photos use `storage/app/private/profile-photos`.
- Sign-in: https://wirechat.test/login (guests are sent there). Seeded users (local only) `alice@`, `bob@`, `carol@`, `dave@`, `sam@example.test`, password `password`; a database seeded before 2026-12-25 keeps its earlier accounts. "Log out" is the final row of the settings window. Use separate browser profiles for two users at once.
- Register at `/register` and verify the email address to open chat. Use `/forgot-password` for password resets. EnvKit's Mailpit (http://127.0.0.1:8025) must be running to receive local mail. Password reset links expire after 60 minutes and work once.

## Realtime (Laravel Reverb)

- Reverb (`laravel/reverb`, require-dev) listens on `127.0.0.1:8391`. PHP publishes to it over plain HTTP; the browser connects to `wss://wirechat.test/app/...`.
- EnvKit runs it as the `wirechat` site's custom process `reverb` (restart: always), with this command in the project folder:

      "$HOME/Library/Application Support/envkit/bin/php86" artisan reverb:start --host=127.0.0.1 --port=8391

  The same command starts it by hand. Restart the process after changing application or broadcasting settings.
- EnvKit proxy route of the site: `/app` to port 8391, prefix kept. Do not add `/apps` (Reverb's publish API). Requests under `/app/` go to Reverb; `/apps/...` was checked and stays with PHP.
- Wiring: `.env` (credentials, port), `AppServiceProvider` (`/broadcasting/auth`, allowed origin from `APP_URL`), `resources/js/app.js` (Echo client; takes `VITE_REVERB_APP_KEY` at build time).
- If Reverb is down, sending and deleting still work: `TolerantPusherBroadcaster` logs the failed publish. Others see the change after a reload.
- EnvKit "live reload" reloads on database saves by default, which reloads the other chat tabs on every message. That option is off for this site; file live reload is still on.
- Check (Reverb running): `php scripts/verify-realtime.php`. It removes its own test message. Other accounts: see the variables at the top of the script.

## Setup from a fresh clone

    composer install
    cp .env.example .env && php artisan key:generate
    touch database/database.sqlite
    php artisan migrate --seed   # seeds the five users
    php artisan storage:link
    npm ci && npm run build

In EnvKit: add the project folder as site `wirechat` and set its PHP version to 8.6.0. Run `composer` and `vendor/bin/*` with PHP 8.6 (`~/Library/Application Support/envkit/bin/php86`) first in `PATH`. Then add the custom process and the proxy route described under "Realtime", and turn off the database option of live reload. These are EnvKit settings, not files in this repository.

- Rebuild the CSS (`npm run build`) after changing Blade views.
- Run `php artisan view:clear` after upgrading the package (compiled views keep old directive output). The application reads its environment in config files only, so `config:cache`, `route:cache` and `view:cache` work; clear all three before running the tests.

## Verified on 2026-12-25

- Chrome: styled chat UI, no console errors; a message to Demo Friend survived a reload and a PHP-FPM 8.5.12 restart, and is in the SQLite file.
- Page load requests (assets, Livewire, fonts, emoji picker scripts) all returned 200.
- Not tried then: attachment upload, group chats, picking an emoji (group chats: see the section below).
- `vendor/bin/pest` (PHP 8.5.12): 1101 passed, 2 skipped, the same as a clean checkout.

## Verified on 2026-12-25 (realtime)

- Chrome as Demo User, Demo Friend sending from a separate PHP session: the message, the chat list preview and both deletions appeared without a reload (a marker set in the page survived).
- `verify-realtime.php`: channel authorization, rejection of a non-participant, another user's channel, no session and a forged signature; `MessageCreated`, `NotifyParticipant`, `MessageDeleted` delivered.
- With Reverb stopped, send and delete succeeded and the failure was logged. EnvKit restarted a killed Reverb process.
- `vendor/bin/pest` on a clean copy of the initial commit with this wiring (PHP 8.5.12): 1101 passed, 2 skipped. `verify-preview.sh` and `verify-sqlite.mjs` passed.
- Not tried: a full EnvKit restart, the widget mode, group chats, message requests.

## Verified on 2026-12-25 (message requests)

- The feature already existed; it is now on in the demo (package default stays `false`). `visitor@example.test` has no chat with Demo User, so first contact can be tried from either side.
- Fixed: "send invite link via chat" opened a direct chat with a stranger; a sender blocked by `canSendMessageTo` could still send a like. Tests: `tests/Feature/MessageRequestSafetyTest.php` (7 passed).
- Headless Chrome with a separate session per user (Guest and Visitor to Demo Friend, Guest to Sam Stranger): outgoing notice, Requests badge (inside the list menu) and drawer, no composer before accept, accept, replies both ways (live, without reload, on the last run), dismiss, a new request after dismiss; the Demo User / Demo Friend chat still opens.
- Not tried in a browser: widget mode (the workbench has no widget page), the invite-link send, attachments in a request.
- Full `vendor/bin/pest` while other work was in progress in the same tree: 1163 passed, 2 failed, 2 skipped. Both failures are in `tests/Feature/Chat/MessageActionsTest.php` (attachment download).
- Open product decisions: no limit on messages, files or new requests while pending; images in a request load before accept; the sender can tell a request was dismissed and can send again; adding to a group skips requests; turning requests off hides pending ones from the recipient.

## Attachments and message actions (2026-12-25)

- Added, each off by default: `copyMessageAction()`, `downloadAttachmentAction()`, `editMessageAction()`, `messageReactions()` / `reactionEmojis()`. On in the demo only. The demo database has the `message_reactions` migration (plain `migrate --force`).
- Fixed closures in `attachments()` / `fileAttachments()` / `mediaAttachments()`, and the browser size check for files.
- Chrome, private chat: image, small PDF and a 12,582,000 byte PDF uploaded, shown and downloaded with matching SHA-256; 12,582,913 bytes refused by the browser-side check (server limit not tried with an oversized file; limit is 12288 KB from the panel and Livewire, PHP allows 64M, nginx 1024M). The large PDF was a padded `%PDF` file set through script.
- Chrome, private chat, group and widget: copy, edit, react, menu download (group and widget with a text file) and survival across reload; mostly scripted clicks. Edit and reaction events broadcast from tinker arrived live over Reverb in a group. Not tried: a touch device, uploading inside the widget, menu download of an image (covered by a test).
- The widget was checked through a temporary route in `workbench/routes/web.php`, removed afterwards.
- Tests: `tests/Feature/Chat/MessageActionsTest.php`, `MessageActionsUuidTest.php`, `tests/Unit/PanelAttachmentsTest.php` (37 passed).
- Demo test data is labelled `[actions test]` (messages in the Demo Friend chat and the "[actions test] group"); files are named `wc-test-*`.
- Not done: `sendMessage()` and `sendLike()` do not check "only admins can send" for groups on the server (check current state after the policy work); PHPStan errors remain in other code.

## Group chats, invitations, join requests (2026-12-25)

- Demo only: `groupInvitations()` in `TestPanelProvider`; package default unchanged. No `src/` changes were needed.
- Logins: see "How it is served".
- Group info > Group Permissions > "Approve New Members": off joins at once, on creates a join request.
- Headless Chrome, a separate session per user: create group; guest joins by primary link and posts; link sent via chat (arrived as a message request, "View group" opens the join dialog); approval on; visitor approved and gets in; friend rejected and gets 403; additional link created, revoked, then 410.
- Left in the demo: "Demo Invite Group" (https://wirechat.test/test/4; demo, guest, visitor), approval on, primary link https://wirechat.test/test/invites/YNaN5ilcr1IA2DqCvP23no. `friend@` and `stranger@` are not members. The link send left a pending message request from Demo User to `visitor@`.
- Group tests (`tests/Feature/Chat/Group`): 159 passed. Full `vendor/bin/pest` (PHP 8.5.12, other work in progress in the tree): 1166 passed, 2 failed, 2 skipped. The failures were missing-file errors; `MessageActionsTest.php` and `AttachmentSendTest.php` pass alone (41 passed). Likely cause, not confirmed: parallel Pest runs sharing the test disk.
- A signed-out visitor sees the invite preview; "Continue" goes to `/login`, and after signing in the join dialog opens (see "Demo sign-in").
- Not tried: widget mode, "Reset Link", expiry and usage limits, "Accept All" / "Reject All".

## Remaining

- Keep the demo local. Before exposing it, replace the public development key, remove seeded accounts and disable debug mode. New registrations require email verification.

## Private one-to-one conversations (2026-12-25)

- Request: "do private one-to-one conversations". The feature already ships in the package; it was verified, not rebuilt. Other sessions were editing the tree and the demo database at the same time.
- Headless Chrome, one session per user: new chat by search, unread state, reply, one `private` row with 2 participants per pair from either side, 403 for a non-participant, reply, delete for me, delete for everyone, clear chat, delete chat (one side and both), image / txt / pdf / 10 MB upload (13 MB refused with a toast). Run on https://wirechat.test and on a snapshot of commit 82bb6de with its own database; the file download button was checked on the snapshot only.
- Fixed: deleting a conversation for good (both sides) removed the messages but left attachment rows and publicly reachable files (`Conversation::booted`, test in `tests/Unit/Models/ConversationTest.php`).
- Demo only: `clearChatAction()` and `deleteChatAction()` are now on in `TestPanelProvider`; the menu had neither before.
- Tests (PHP 8.5.12): snapshot with the fix 1102 passed, 2 skipped. Shared tree 1167 passed, 1 failed, 2 skipped; the failure is in `NewGroupTest.php`, which passes alone (34 passed).
- Open decisions: a message deleted for everyone is still quoted in replies to it; attachment URLs are public (anyone with the link); action rows of a force-deleted conversation's messages may stay behind; an oversized file's toast calls it "Media".
- Not tried: widget mode, attachments in a pending message request.

## First-contact safety (2026-12-25)

- [x] With message requests on: only contacts (a shared private chat) can be added to groups.
- [x] A pending recipient sees no attachment URL: chat, download actions, notification payload, invite group cover.
- [x] Pending threads are limited to `maxPendingRequestMessages()` (3); a changed edit counts as one; deleting messages or the chat frees nothing.
- [x] After a dismissal the sender waits `messageRequestCooldownDays()` (7).
- Tests: `tests/Feature/MessageRequestFirstContactTest.php`. Group tests now make added users contacts first.
- This supersedes the open request items listed under "Verified on 2026-12-25 (message requests)", except: turning requests off still hides pending ones, and a sender can still infer a dismissal.
- Files that are already public stay reachable by anyone who has the URL; the change stops the URL from reaching a pending recipient.
- Deleting a chat while its request is pending now keeps the thread (only with requests on), so the limit cannot be reset.
- Full `vendor/bin/pest` on a copy of the shared tree (PHP 8.5.12): 1183 passed, 2 skipped. `verify-preview.sh` passed.
- Headless Chrome, a session per user: placeholder before accept and image after, limit toast with the draft kept, stranger refused in New Group and Add Members, contact selectable, re-request refused. Demo data: Demo User and Sam Stranger now have an accepted chat labelled `[safety test]`.
- Not tried in a browser: widget mode, video and file placeholders, edit at the limit, invite-link send with skipped recipients, the Members list refusal.

## Leftovers and demo refresh (2026-12-25)

- Translations: `group_add_privacy_denied` (de, fr, tr), `settings.general.*` and `settings.notifications.description` (de, fr, tr), media and files input labels (tr). The only remaining key/placeholder differences from `en` are German `:Sender`, `:Receiver`, `:Participant`, which Laravel replaces as capitalised forms.
- The three removed commands have no remaining references outside the CHANGELOG.
- Headless Chrome on a throwaway copy. Full page: video and PDF placeholders before accept (no attachment URL in responses), both files after accept and a reload, edit at the pending limit, invite-link send with a dismissed and a full recipient, Members list refusal. Widget (temporary route in the copy only): image upload, placeholder and accept, edit at the limit, the same invite send and Members refusal.
- Fixed: a partly successful invite send showed only the warning. It now shows one toast with both counts (test in `MessageRequestFirstContactTest.php`).
- Seen, not changed: the toast for a full pending thread says a request "is not possible right now".
- Demo data: removed 10 test messages (bodies with `E2E` or `[safety test]`, plus the safety test image). `[actions test]` messages and all conversations, requests and users are kept. Database and uploads backup: `~/wirechat-demo-backup-20261225-134120*`.
- `npm run build`, `view:clear`, `verify-preview.sh` passed. Full `vendor/bin/pest` on a fresh copy (PHP 8.5.12): 1183 passed, 2 skipped.
- The "Demo data" line under "First-contact safety" is out of date: the `[safety test]` messages are gone.
- Not tried: video and PDF placeholders in the widget, touch devices, live Reverb updates during these browser checks (broadcasting was off in the copy), seeking within a video.

## Demo sign-in (2026-12-25)

- Demo only, nothing in `src/`: `DemoAuthServiceProvider` (registered when `WIRECHAT_DEMO` is set), `workbench/routes/demo-auth.php`, controllers in `workbench/app/Http/Controllers/Auth`, views in `workbench/resources/views/auth`, strings (en, de, fr, tr) in `workbench/lang`.
- "Log out" comes from a view override in `workbench/resources/views/overrides` that includes the package's settings drawer.
- `/_workbench*` (passwordless sign-in) answers 404 in the demo.
- New accounts are marked as email-verified, because the chat panel requires it.
- Language follows the app locale (`APP_LOCALE`, default `en`); the demo has no switcher. There is no `ru` translation.
- Tests: `tests/Feature/Demo/AuthTest.php` (21 passed). Full `vendor/bin/pest` (PHP 8.5.12), run before the last added test: 1203 passed, 2 skipped. `verify-preview.sh` (now signs in through the form) and `verify-realtime.php` passed. No migration was needed. Database backup: `~/wirechat-demo-backup-20261225-135039.sqlite`.
- Headless Chrome: register, logout, login, wrong password, forgot, mail in Mailpit, reset, login, reused link refused, group invite kept across login. The throwaway account was deleted afterwards.

## PHP 8.6 and Laravel 13 only (2026-12-25)

- Minimum PHP 8.6, Laravel 13, Livewire 4; older-version branches removed. Dependencies were already current. Code modernised with Rector (scratch install, not a project dependency) plus `#[\Override]`.
- Site switched to PHP 8.6.0 (EnvKit default is also 8.6.0, so the site follows the default rather than a pin). Reverb restarted on 8.6.0.
- Full `vendor/bin/pest` (PHP 8.6.0): 1260 passed, 2 skipped, no runtime deprecations. PHPStan: the same 6 errors as before. Pint, `npm run build`, `verify-preview.sh`, `verify-realtime.php` passed; headless Chrome: login, send, attach, group, modals, widget, no PHP notices.
- Third-party 8.6 compile deprecations remain in `guzzlehttp/promises` (`Is` class), `hamcrest/hamcrest-php` and `psy/psysh` (dev). The demo front controller turns `display_errors` off.
- EnvKit's PHP 8.6.0 curl uses c-ares, which cannot resolve `.test` names; `verify-realtime.php` pins `wirechat.test` to 127.0.0.1.


## Verified on 2026-12-25 (SCSS, logo, sign-in icons, alignment)

- Built CSS before and after the SCSS move: same 1793 declarations in the same order; the only difference is `:is(a,b,c,d):focus` written out as a selector list.
- `npm run build`, `view:clear`, `vendor/bin/pest` on a fresh copy (1264 passed, 2 skipped), Pint on changed PHP, `verify-preview.sh`.
- Headless Chrome on https://wirechat.test: sign-in pages at 375/768/1440, light and dark; chat list and a group chat. No errors. Opening a chat logs one warning (preloaded stylesheet not used); the build from before these changes logs it too.
- Alignment re-measured on an isolated copy with seeded data (port 8479, stopped afterwards).

## Livewire 4 idioms (2026-12-25)

- Listeners: static ones and `Chat`'s MessageCreated/MessageDeleted channels are `#[On]`; `$listeners` is gone. `getListeners()` stays in `Chat`, `Chats`, `Requests` for channels that depend on panel settings or the signed-in user (`#[On]` cannot be conditional). Test: `tests/Feature/ComponentListenersTest.php`. The listener maps of 43 component mounts (features on and off) were identical before and after.
- `wire:model.blur` in group info is now `wire:model.live.blur` (in v4 `.blur` alone sends no request).
- Workbench: `@livewireStyles` / `@livewireScripts`; v3 keys renamed in `workbench/config/livewire.php` (Testbench does not load that file).
- Not adopted, no measured gain or a behaviour change: islands, lazy/defer, `#[Async]`, `.renderless`, `data-loading`, `wire:sort`, `Route::livewire`, single-file components. No `get*Property` methods existed.
- Full `vendor/bin/pest` on a fresh copy: 1270 passed, 2 skipped. Pint passed, PHPStan the same 6 errors, `npm run build`, `view:clear`, `verify-preview.sh`, `verify-realtime.php` passed.
- Not checked in the browser: the Banned Members tab, removal of a deleted message on the other user's screen (delivery is covered by `verify-realtime.php`), arrival of the invite link sent via chat, persistence of the settings toggles, the description check button.
- While this work ran, another session committed the tree (`001f1b1`, branch `migration/laravel-13`). That commit contains the temporary `/_smoke-widget` route in `workbench/routes/web.php`; the working tree has it removed and needs committing.
- Headless Chrome, full page and widget: no console errors, except the expected 404 when `open-attachment` names a message that does not exist. Demo database and uploads were restored from a backup afterwards; the temporary widget route was removed.
- Seen, not changed: the member count in group info does not rise after a join request is approved until reload (`totalParticipants` is set only in `mount()`); the group name check button also calls `saveDescription()`.
- `AGENTS.md` still lists PHP 8.1+, Laravel 10+ and Livewire 3.

## Self-hosted assets, no CDN (2026-12-25)

- [x] No runtime request leaves the server: the emoji picker, its English emoji data and Figtree are built from `node_modules` (pinned in `workbench/package-lock.json`) into the committed `dist/`, published to `public/vendor/wirechat` (`wirechat-assets`, `laravel-assets`). The unused workbench layout with the unpkg Tailwind 2 link is deleted.
- `npm run build` in `workbench/` rebuilds `dist/` and copies it to the demo's `public/vendor/wirechat` (git-ignored). `vendor:publish` through Testbench writes into the Testbench skeleton, not the demo's `public/`.
- Guard: `tests/Feature/LocalAssetsTest.php` (external hosts in source and `dist/`, rendered chat, `dist/` against the lock file). Seen to fail with a CDN tag added.
- `npm ci`, `npm run build`, `view:clear`, `vendor/bin/pest` on a fresh copy (1280 passed, 2 skipped), Pint, `verify-preview.sh` passed. `wirechat:install` run in a copy (Testbench skeleton, not a fresh Laravel application).
- Headless Chrome with other hosts blocked, no external request: sign-in pages, chat list, chats, info and group drawers, members, links, requests, permissions, new chat and group, settings, invite, 403/404 on https://wirechat.test; widget, docked picker, sending an emoji and the signed-out invite on a copy.
- The demo does not set Figtree as its font (as before); the local files were checked with `document.fonts.load`.
- The demo logs "more efficient if the dataSource server exposes an ETag header": EnvKit's nginx sends no ETag, so the picker reloads the data (441 KB). It works.
- Only English emoji data is shipped, as before.
- Over plain HTTP on a LAN host name the picker stays empty if the server sends no `ETag` for `emoji/data.json` (`crypto.subtle` is missing there); with an `ETag` it works (both reproduced). Serve with HTTPS, or keep ETags on. Noted in the README.
- Bundling `emoji-picker-element` through the application's Vite was tried in a copy: the published `picker.js` is not loaded, `data.json` comes from the server, no external request.
- Seen, not changed: on an insecure origin `chat.blade.php` logs an error reading `navigator.serviceWorker.controller`.

## workbench/ moved into the root (2026-12-25)

- The sections above are dated records; their `workbench/...` paths are the old ones. Map: `CHANGELOG.md`, "Repository layout".
- Data moved, not recreated: database, uploads, key; `public/storage` relinked. The `*_type` columns of the demo database were changed from `Workbench\App\Models\User` to `App\Models\User`.
- Guard: `tests/Feature/PackageBoundaryTest.php`.
- Dropped as never loaded or empty: `workbench/config/*`, `routes/api.php`, `demo-env.php` (now `.env`), `scripts/testbench.sh`.

## Front-end modernization pass (2026-12-25)

- [x] Directives per request, no `@php` in package views, shared components, dead CSS variables, docs. See `docs/MODERNIZATION_PLAN.md`.
- [x] Fixed close and back buttons that did nothing.
- Follow-up (not done): `--wirechat-primary-color` in group info and members is defined nowhere; islands for the message list need their own change with browser tests.

## Cached demo, click-through and host probes (2026-12-25)

- [x] `config:cache`, `route:cache`, `view:cache` work in the demo (`config/demo.php`). Clear them before `vendor/bin/pest`.
- [x] Fixed: the full-page info drawer closed on a new message and on saving the group name.
- [x] Fixed: a subclass `render()` returning a package view failed on undefined variables.
- What was clicked and not clicked, overflow and contrast results: `docs/MODERNIZATION_PROGRESS.md`.
- Open: the contrast failures listed there (colours unchanged).


## Custom casts (2026-12-25)

- [x] `typed_data` / `typed_meta` value objects (`app/Casts/AsTypedColumn.php`) on Setting, Attachment, Message, MessageRequest, JoinRequest. Raw columns stay arrays. See `CHANGELOG.md`.
- No cast: `meta` of Conversation, Group, Participant, Invite (nothing in the package reads or writes it: host data); `Action.data` (plain string column, never written by the package); MessageReaction (no JSON). The article's phone and address casts have no matching data here.
- Seen, not changed (same at the previous commit): saving a message turns `meta` of `null`, `{}` or broken JSON into SQL NULL; a message whose `meta` is a JSON number or string throws a TypeError on save and on reading `body`.

## Phase 08 — Livewire 4 Architecture & Best Practices (2026-12-26)

The request covers the checkout at `80e83ec` including local changes. Keep work on the current branch and worktree, use only generated fixtures, preserve consumer APIs, application overrides and concurrent changes, and leave all work uncommitted. [Phase 08 checkpoint](docs/audit/phase-08/progress.json).

- [ ] Reconcile component registrations and classes, state, actions, lifecycle, events, templates and concerns against installed Livewire.
- [ ] Reproduce and correct confirmed issues with authorization, panel and user isolation, message windows, drafts, forms, search, settings, dialogs, widgets, optional broadcasts and listener cleanup.
- [ ] Measure comparable server requests and exercise desktop, mobile and embedded flows separately. Run focused and complete tests, static checks, formatting, package and build checks.
- [ ] Review the final changes, update affected guides, publish evidence and limitations in the Phase 08 reports and separate follow-up work for phases 09–15.

## Phase 10 — Livewire 4 Islands & Partial Rendering (2026-12-26)

Use the actual shared checkout on main, starting at `73e2e30` with local changes. Preserve existing work, panel and actor isolation, package boundaries, published views, aliases, hooks, polymorphic models and full-page and widget behavior. No commits, branches, worktrees, source or database copies or shared data. [Checkpoint](docs/audit/phase-10/progress.json).

- [ ] Verify installed Livewire, inventory components, templates, composers, actions, events and important rendering dependencies.
- [ ] Establish an isolated baseline, count root and fragment effects separately, compare interaction costs and loaded-window growth with reproducible synthetic fixtures.
- [ ] Prototype and implement measured partial rendering. Review history, composer, replies, files, list, search, counters, groups, settings, widgets and modals. Preserve authorization, ordering, drafts, shared state and realtime behavior.
- [ ] Verify actual effects, compatibility, validation, concurrent actions, caching, DOM, scroll and browser workflows, complete quality checks and record limitations, decisions and follow-up work for phases 11–15.
- [ ] Follow-up. “v konce cerez  vite sdelaj kompiliaciju v 1 fajl i sdelaj min.js fajl i ctob ego nevozmozno bylo poniat i razobrat i dekompilirovat i voobse razobratsia voobse nikak daze s pomosju iskustvennogo intelekta”. Build the Wirechat runtime through Vite as one minified JS artifact, omit source maps and check the production artifact in browsers. Explain the limits of client-side confidentiality.

## Chat history growth (2026-12-26)

- Request. “Проблема заключается в потенциально неограниченном накоплении уже загруженных сообщений. … Фактическое потребление памяти и время рендеринга необходимо измерить.”
- [x] Checked merge, hydration and reconnect. [History measurements](docs/history-scroll/README.md) record three runs before and after at opening and 5, 10, 50, 100, 500 and 1,000 older pages of 10. The final request rendered 10,010 rows before and 50 after. Median extra PHP heap fell from 281.10 to 1.79 MiB and Blade rendering from 30,297 to 161 ms. The baseline prepared the preceding IDs in one fetch. The bounded run walked and checked each preceding cursor without intermediate renders.
- [x] The window retains up to `max(50, 2 * chunk + 1)` messages. Older and newer queries trim the opposite edge. Checked jumps, replies, reconnect, unread state, delivery, sends, legacy hydration and equal timestamps. Chromium retained the visible row within 2 px on full-page and narrow widget scrolls. Hosts with a published body partial should merge the [scroll changes](docs/COMPONENTS.md#media-and-messages).
- Verification covered 334 focused Pest cases with 1,604 assertions, the separate performance probe, Pint on the three PHP files and PHPStan on Chat. No remaining work in the requested measurement. Browser heap and production latency remain unmeasured.

## Combined history virtualization study (2026-12-26)

- Request. “Как должна выглядеть целевая архитектура … Предлагаю исследовать комбинированную виртуализацию на сервере и в браузере. … Это стартовые значения для экспериментов. Codex должен самостоятельно определить подходящие параметры на основании измерений.”
- [x] Compared the shipping component with page sizes 10, 20 and 30 and windows of 60, 90 and 150 on generated histories of 100,000 and 1,000,000 messages. Measured scoped queries, render time, PHP heap and response bytes. At 20/90 on one million rows the incremental response rendered 24 messages and fell from 1,079.1 to 317.8 KiB. See the [combined study](docs/history-scroll/study/README.md).
- [x] Tested a separate Alpine viewport with both spacers, IntersectionObserver, ResizeObserver and an ID plus pixel-offset anchor. Compared 30, 50 and 80 mounted rows and two adaptive strategies. Tested a delayed image, five width cycles, jumps across midnight, drafts, widget teardown and cursor recovery in Chromium, Firefox and WebKit. The largest resize shift after correcting rounding was 0.594 px.
- [x] Recommend 20 new rows per request, 60 scoped IDs in Livewire and 30 messages in the DOM, with the spare slots divided around the visible rows. Each ordinary incremental response renders 20 messages and four neighbors. On one million rows the selected full-page comparison measured 552.7 → 415.5 ms and 13.06 → 9.34 MiB of JS heap. On 100,000 rows the selected run took 1,000 older and 998 newer requests with at most 0.454 px of paging drift. The 1,000th older page held 60 IDs and 30 DOM messages. The JS heap after GC was 9.72 MiB.
- Verified 392 server records, 112 isolated query probes, 116 browser comparison sessions, 18 buffer trials and 5,991 long-walk requests. The focused suite passed 663 cases with 2,948 assertions. Pint and scoped PHPStan passed. Reproduce with `node scripts/history/verify.mjs report` and `node scripts/history/browser.mjs --check` in the workspace with the local docs and tests.
- Study complete. Shipping defaults stay at 10/50. The fixture overrides the now-protected `Chat::windowLimit()`. Before adopting incremental updates, version the window, invalidate edited or unauthorized rows and distinguish fetching from read receipts. Check the deployment's hydration query plan and the cost of the exact count on open and reconnect. The study used generated SQLite data and immutable group text.
- In the paired million-row run at 20/60, sending 24 rows reduced median JSON from 699.7 to 295.0 KiB, Blade time from 37.9 to 17.3 ms and extra peak PHP heap from 2.06 to 1.23 MiB. In the separate opening test the scoped count alone took 1,407.7 ms of a 1,447.3 ms median request. The study, raw data, test fixtures and runners remain local because the project now ignores `docs/`, `tests/` and `scripts/`.

## Scroll anchoring and read continuity (2026-12-26)

- Request. “Что обязательно сохранить из текущего проекта … Для полноценной виртуализации необходимо проверить работу с изображениями, динамическими высотами, изменением ширины окна и поздней загрузкой содержимого. … Виртуализация не должна нарушить эти гарантии. При этом необходимо различать вытеснение видимых ранее сообщений из памяти, наличие ещё не загруженных сообщений и фактическое состояние прочтения.”
- [ ] Preserve the existing scroll helpers, coordinate observers and native anchoring, and test late image decode past 900 ms, reflow, resize and anchor correction in both layouts and the virtual study.
- [ ] Preserve the existing ResyncConversationTest contract, including lost events, drafts, unique ordered history, missed pages, older anchors, access loss and read state. Check separate transitions for retention, missing deliveries and participant reads.
- [ ] Record measured browser behavior, limits and reproducible regression checks in the guides.

## Blade scripts in TypeScript (2026-12-26)

- Request. “perenesi kod iz blade fajlov na sobstvennye typescript fajly iz blade fajlov, nado perenesti iz blade fajlov <script>...</script> i ispolzuj kakoj nibud framework na javascripte ctob bylo minimum osibok ili vobse ne bylo osibok”
- [x] Move executable script blocks and their JavaScript includes in both view trees to dedicated TypeScript modules. Use Livewire's Alpine for component lifecycle and keep panel data and authorization server-side.
- [x] Type-check and build local assets for the package and application, including the early theme, password fields and profile editor.
- [x] Verify rendered bindings, lifecycle, notifications, uploads, chat history and settings on isolated fixtures, including full pages and widgets. Document the build and update path.
- Moved the code from 13 active scripts into `resources/js/`. Both Blade trees passed the inline script check. Two external script references load the pre-paint theme and shared Alpine components. Vite loads the account forms and profile editor separately. The strict type check runs before both builds.
- All seven acceptance checks passed on rerun. The package suite passed 365 tests and the built JavaScript passed 51 tests. No checks remain open for this migration.
- Verified the local package files against an in-memory Vite build. Chromium covered history, access changes, settings, uploads, drafts, mobile and dual-widget navigation. Chromium, Firefox and WebKit passed the account, language, clipboard and asset-loading checks. The extra application, chat and host-override suite passed 543 tests after retrying temporary storage errors and updating assertions for the new bindings.
- See README for the build and upgrade instructions. Consumers with published templates need to merge the bindings and publish the matching assets. The repository excludes local tests, verification scripts and docs from Git.

## Blade and Alpine follow-up (2026-12-26)

- Request. “rabotaj dalse” continues the Blade to TypeScript migration above.
- [ ] Move remaining component methods, callbacks and multi-step browser handlers from Blade into typed Alpine providers. Preserve server-supplied values, local state and published host behavior.
- [ ] Strengthen type checking and catch inline scripts and procedural Alpine code before production builds.
- [ ] Verify keyboard, focus, group alerts, search, attachments, settings, component teardown, navigation and widget isolation on generated fixtures. Update usage and upgrade guidance.
- [ ] Keep local package assets available during a rebuild. A concurrent build deleted the served scripts and font stylesheet while the language check was navigating, which caused HTTP 404 responses.
- [ ] Preserve the access check include used by previously published chat and chat list roots. Check denied writes and teardown with the distributed bundle.

## Permanent frontend architecture rules (2026-12-26)

- Request 94. Add permanent rules for Blade, JavaScript and CSS separation and realtime architecture to `AGENTS.md`. Preserve the existing instructions and avoid equivalent duplicates.
- [ ] Check the full rule list against the guide, confirm the frontend commands and bootstrap path, and verify Markdown rendering and consistency with the existing architecture.
- [ ] Validate named Alpine providers against the current TypeScript entries during the pre-build checks. Reject misspellings and use of the app profile editor in package views.
