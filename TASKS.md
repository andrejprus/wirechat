# Project task register

## Request history

- Initial request: install https://github.com/wirechat/wirechat?ref=BestOfLaravel.com here and use SQLite.
- Follow-up: provide a URL where the result can be viewed.
- Follow-up: add realtime broadcasting, using only PHP on the server (Laravel Reverb).
- Follow-up: message requests for safer first contact.
- Follow-up: group chats with invitations and join requests (already in the package; switched on in the demo).

## Acceptance criteria

- [x] Check out the WireChat repository in this project directory.
- [x] Configure the local Laravel workbench to use SQLite and verify the actual connection.
- [x] Start the local preview and provide its working URL.
- [x] Record verified setup steps and any remaining work in the project guide.
- [x] Messages, deletions and the chat list update without a reload.
- [x] Demo: create a group, invite by link or chat, join directly or by admin-approved request, reject a request, revoke a link.

## Status

Done. The demo runs at https://wirechat.test on a SQLite file.

## How it is served

- EnvKit site `wirechat` (type detected, web root `public/`, PHP 8.5.12 for this site only; PHP 8.6 prints deprecation notices from vendor code).
- `public/index.php` boots the Testbench workbench under nginx/PHP-FPM. No `testbench serve` process or port: EnvKit does not allow managed processes on proxy sites.
- `workbench/demo-env.php` holds the demo settings. The tests do not load it.
- Database: `workbench/database/database.sqlite` (git-ignored). Uploads: `workbench/storage/app/public`.
- Opening the site signs in as `demo@example.test`. Demo Friend: https://wirechat.test/_workbench/login/friend@example.test (all five seeded users have password `password`; no login form).

## Realtime (Laravel Reverb)

- Reverb (`laravel/reverb`, require-dev) listens on `127.0.0.1:8391`. PHP publishes to it over plain HTTP; the browser connects to `wss://wirechat.test/app/...`.
- EnvKit runs it as the `wirechat` site's custom process `reverb` (restart: always), with this command in the project folder:

      sh workbench/scripts/testbench.sh reverb:start --host=127.0.0.1 --port=8391

  The same command starts it by hand. Restart the process after changing demo or broadcasting settings.
- EnvKit proxy route of the site: `/app` to port 8391, prefix kept. Do not add `/apps` (Reverb's publish API). Requests under `/app/` go to Reverb; `/apps/...` was checked and stays with PHP.
- Demo wiring: `workbench/demo-env.php` (credentials, port), `WorkbenchServiceProvider` (`/broadcasting/auth`, allowed origin), `workbench/resources/js/app.js` (Echo client; its key must match `REVERB_APP_KEY`).
- If Reverb is down, sending and deleting still work: `TolerantPusherBroadcaster` logs the failed publish. Others see the change after a reload.
- EnvKit "live reload" reloads on database saves by default, which reloads the other chat tabs on every message. That option is off for this site; file live reload is still on.
- Check (Reverb running): `php workbench/scripts/verify-realtime.php`. It removes its own test message.

## Setup from a fresh clone

    composer install
    (cd workbench && npm install && npm run build)
    mkdir -p workbench/storage/app/public
    ln -s ../workbench/storage/app/public public/storage
    workbench/scripts/testbench.sh migrate:fresh --force   # erases the demo data; seeds the five users
    workbench/scripts/testbench.sh view:clear

In EnvKit: add the project folder as site `wirechat` and set its PHP version to 8.5.12. Then add the custom process and the proxy route described under "Realtime", and turn off the database option of live reload. These are EnvKit settings, not files in this repository.

- Rebuild the CSS (`npm run build` in `workbench/`) after changing Blade views.
- Run `workbench/scripts/testbench.sh view:clear` after changing a panel provider.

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
- Logins (password `password`): `https://wirechat.test/_workbench/login/<email>` for `demo@`, `friend@`, `guest@`, `visitor@`, `stranger@example.test`.
- Group info > Group Permissions > "Approve New Members": off joins at once, on creates a join request.
- Headless Chrome, a separate session per user: create group; guest joins by primary link and posts; link sent via chat (arrived as a message request, "View group" opens the join dialog); approval on; visitor approved and gets in; friend rejected and gets 403; additional link created, revoked, then 410.
- Left in the demo: "Demo Invite Group" (https://wirechat.test/test/4; demo, guest, visitor), approval on, primary link https://wirechat.test/test/invites/YNaN5ilcr1IA2DqCvP23no. `friend@` and `stranger@` are not members. The link send left a pending message request from Demo User to `visitor@`.
- Group tests (`tests/Feature/Chat/Group`): 159 passed. Full `vendor/bin/pest` (PHP 8.5.12, other work in progress in the tree): 1166 passed, 2 failed, 2 skipped. The failures were missing-file errors; `MessageActionsTest.php` and `AttachmentSendTest.php` pass alone (41 passed). Likely cause, not confirmed: parallel Pest runs sharing the test disk.
- A signed-out visitor sees the invite preview, but "Continue" goes to `/login`, then `/_workbench`, which signs in as Demo User and drops the invite. A real app needs its own login that keeps the session.
- Not tried: widget mode, "Reset Link", expiry and usage limits, "Accept All" / "Reject All".

## Remaining

- Sign-in is automatic, so do not share the site publicly or on the LAN.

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
