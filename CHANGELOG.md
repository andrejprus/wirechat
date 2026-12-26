# Wirechat Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

---


## [Unreleased]

### Livewire rendering

- Selecting or cancelling a reply and changing temporary attachments can update the composer previews alone. Searches, pagination and regular message notifications can update just the conversation results. Changes to access or dependent controls use a coordinated render.
- Kept a draft typed while a send is pending, preserved unrelated validation errors and scoped input, message and scroll targets to each widget. A jump to a loaded visible message can now run without rendering HTML.
- Preserved full rendering for component subclasses and published templates without the new boundaries. When merging the new views, update the local package assets at the same time.
- Bundled chat controllers, theme setup and the optional emoji picker in a single local `wirechat.min.js` built with Vite. Repeated widgets share the script. Guest pages still load their small theme initializer.

### Theming variables
- Form controls, the range input, scrollbars and the settings window read optional `--wc-*` CSS variables, so a host can restyle them without rebuilding. The panel colours are also available as utilities, such as `bg-wc-light-primary`. The default look is unchanged. See [the list](docs/DESIGN_SYSTEM.md#variables). Rebuild styles after updating.

### Sending a like
- The like and the conversation's new position are saved in one transaction: if the second fails, no message is left behind. It is broadcast after the commit, also inside a caller's transaction.

### Read state after a reconnect
- An open chat marks the conversation read only once its newest message is loaded. After missing more messages than one page, they stay unread until the reader scrolls down to them. A broadcast that arrives after lost events now loads the gap instead of appending past it.

### Settings

- The [settings window](docs/SETTINGS.md) now supports localized search, direct links to controls and keyboard navigation. It centers on desktop, fills a small screen and stays inside embedded chat.
- The accompanying application adds name and photo editing, local cropping, undo and a device appearance choice. An outdated tab cannot replace a more recent name or photo. Language selection and logout remain application features. The package continues to use the host's profile accessors.
- Chat avatars show the fallback icon while a new photo loads and after a photo is removed on a Livewire update.
- Back and Escape return focus to the selected result even when a section takes longer to appear. Opening a result with Enter preserves focus in the search field on return.
- Settings pages recheck panel availability on every update. Call `parent::hydrate()` in overrides of `SettingsPage::hydrate()`. Panels with broadcasting disabled skip Echo subscriptions for the list, conversation and message requests.
- Merge published settings and avatar views and translations and rebuild styles. The package settings require no database migration. The local application uses PHP GD for photo uploads and adds a [guarded repair for older users tables](docs/SETTINGS.md#profile-photos).

### Source and resource paths

- Package PHP files moved from `src/` directly to `app/`. The namespace is still `Wirechat\Wirechat\`. Local application templates moved to `app/views/` and their translations joined `lang/`.
- The existing `wirechat::` and `app::` keys still resolve. Package archives and the `wirechat-translations` tag exclude the local auth and mail catalogs.
- In an existing checkout, run `composer dump-autoload`, `php artisan view:clear` and `npm run build` to refresh generated paths and styles.

### Last message and unread counts
- A chat that fits on the first page now takes its total from that page. For longer histories, the default SQLite count resolves the viewer's visibility markers once per query. Host-defined relations and filters keep their original count.
- Single-conversation counts now recheck the active participant and read marker, including after a second session reads the chat or the participant leaves. This can add a scalar lookup when the caller supplied a loaded participant. List badges use the projected count or existence field. Message read status stops at the first unread row.
- Conversation discovery starts from active memberships. History and replies share author and attachment batches. Group invitation previews, notification recipients and group selection reads are batched. Former-member pages keep their place when a member rejoins.
- Dismissing a UUID conversation now avoids comparing its key with an integer action target on MySQL, MariaDB and PostgreSQL. This prevents a failed delete or removal of another target's action. SQLite continues to clean up exact UUID matches.
- The group member list checks the restored page against active memberships and reuses the visible actor for rendering. Searching without that actor still checks their actual membership and group permissions.
- [Phase 06](docs/audit/phase-06/README.md) records the SQL and hydration budgets and the separate MariaDB repeatable-read limitation.
- The preview of a chat and of a message request is the newest message of its history, by `created_at` and then by key. It was the message with the highest key, so imported older messages could take its place. `Conversation::lastMessage()` follows the same order; reading it lazily on a very long chat costs about twice as much as before.
- The chat list and message requests find that message by looking backwards from the newest one instead of reading the whole history. New: `Conversation::scopeWithLastMessageId()` and `Conversation::loadLastMessages()`. An application model that overrides `lastMessage()` has its relation loaded as before.
- `getUnreadCountFor()` and `unreadMessages()` no longer count a loaded `messages` relation, which may hold only a part of the history; they ask the database. Code that relied on the loaded relation makes a query now.
- `Participant::latestMessage()` follows the same order, by `created_at` and then by key, instead of taking the highest key. A participant model that overrides it keeps its own.

### Second security review
- Chat info no longer lazy loads the other person's account, which stopped applications that call `Model::preventLazyLoading()` on the next request.
- The chat header view no longer queries the database; its composer passes `latestJoinRequestId` and `ownsGroup`. Published copies of `chat/partials/header.blade.php` keep working.
- An upload that fails without a reason says that the file could not be uploaded, not "Validation error: undefined". New translation key `wirechat::chat.labels.upload_failed`; add it to published language files and republish `chat/partials/footer.blade.php` if you published it.
- A blank text sent with an attachment no longer becomes an empty message, a search for "0" filters the member lists, "load more" stays when every loaded member was removed, and an array as the name or description of a new group is refused. Republish `chat/group/members/list.blade.php` if you published it.
- A search of more than 50,000 bytes finds nothing on SQLite instead of ending in a server error.
- A new group photo that cannot be stored or saved no longer costs the group its old one.
- Choosing media that has no preview (HEIC, WebM and the like, where the panel allows it) or a group photo that is not an image no longer ends in a server error. Republish `chat/partials/footer.blade.php` and `new/group.blade.php` if you published them.
- A database that stays locked shows the "busy" toast, not an error page, when accepting or dismissing a message request, creating a chat or a group, and saving a group permission or description.
- A group name or description sent as an array is refused like any other invalid value; it passed the length limits before. Group info shows the saved name and description while a rejected one is still in the field. Republish `chat/group/info.blade.php` if you published it.
- The invite lobby of a group deleted meanwhile answers 404 instead of a server error. A subclass of `Lobby` with a `hydrate()` of its own has to call `parent::hydrate()`.
- Deleting the message somebody was replying to made every later request of that open chat answer 404. The reply is now dropped and the typed message is sent.
- Security: an open chat of a member who was removed meanwhile rendered newer messages and edits on the next request. It now closes and sends the user to the chat list. A subclass of `Chat` with a `hydrate()` of its own has to call `parent::hydrate()`.
- Security: a request that named the same component twice skipped the re-check of the member, past member, banned and join request dialogs, so a removed or demoted user could still list and search them.
- Security: `forceClose()`, `skipPreviousModal()`, `skipPreviousModals()` and `destroySkippedModals()` could be called from the browser and answered with every public property of the dialog, models included. A dialog (`ModalComponent`) now serializes to `null`, so neither these nor a method of yours that returns `$this` sends it. The methods stay chainable in PHP.

### Languages
- A regional default such as `es-MX` now selects the corresponding language in the local application's dropdown. Escape can dismiss an open list while keeping the settings search. Invite creation dates use the active language, including month names in Hindi and Indonesian.
- Wirechat is now translated into Russian (`ru`) and Lithuanian (`lt`).
- Added Czech, Danish, Spanish, Finnish, Hindi, Hungarian, Indonesian, Italian, Japanese, Korean, Latvian, Dutch, Polish, Portuguese, Romanian, Slovak, Swedish, Ukrainian, Vietnamese and Simplified Chinese. The local sign-in and settings screens share one dropdown with country flags and native language names for all 26 locales.

### Image thumbnails (opt-in)
- New panel method `imageThumbnails()`: message images and group photos are shown as WebP copies of at most 960 and 256 pixels, turned upright and without the metadata of the original. Off by default.
- Needs `composer require intervention/image:^4.2` (listed under "suggest") and GD or Imagick with WebP. Without them, and for SVG, GIF, animated WebP or PNG and images over 24 megapixels or 30 MB, the file itself is shown as before.
- Copies are made on first request by the new route `wirechat.attachment.image`, which asks the same as a download and answers 404 otherwise, stored beside the file and deleted with it. Images of a panel with thumbnails therefore go through PHP, also on a public disk. Pages for people outside a group (invite page, lobby, invite preview), notifications and users' own avatar URLs are unchanged.
- The original stays reachable through the download action. New: `Attachment::thumbnailUrl()`, `Group::coverImageUrl()`. Republish the views you published.

### Chat list
- A group renamed, or given another photo, by someone else updates the chat list of its members without a reload. `ParticipantStateChanged` carries a new value, `details`, sent to everybody still in the group (one event per 100 members).

### Panel middleware on Livewire updates
- **Host-visible:** `middleware()` and `chatMiddleware()` of a panel now also run for the Livewire requests of its pages, not only when a page is loaded. Livewire itself repeated only a short list such as `auth`, so a subscription, verification or tenant check stopped nothing once the page was open. A middleware that denies or redirects now does so on the next action.
- Not repeated: the `web` group, throttles, signed URL checks and `belongsToConversation` (components check membership themselves). A widget lives on a page of your application, so no panel middleware runs for it.
- Your own routes are not affected: only `PersistPanelMiddleware`, which Wirechat's routes carry, is added to Livewire's persistent list. Run `php artisan route:cache` again if you cache routes.

### Search
- On SQLite, the chat list, member, banned, past member and default user searches ignore upper and lower case for every letter ("zoë" finds "ZOË", "ß" finds "SS"), not for ASCII letters only. It is done by a `wirechat_fold()` function the package adds to the connection while searching; no columns or migrations. MySQL, MariaDB and PostgreSQL search as before. A `searchUsersUsing()` callback is unaffected; `Wirechat\Wirechat\Support\Like::orWhereContains($query, $column, $needle)` gives it the same search.

### Browser-facing surface
- `handleComponentTermination()` can no longer be called from the browser (it redirected to any URL it was given). PHP callers are unchanged. The group member count and the invite lobby's invite, conversation and group are locked against client writes.

### Live updates
- What renders: group info, the member, past member and banned lists, join requests, invite links, permissions, the lobby, the chat list, and a group chat when its name, picture, permissions or your role change (the join request banner is updated without rendering the chat).
- Parts of the chat now render again when somebody else changes what they show, with no polling. Needs broadcasting and a queue worker (or the `sync` queue). At most one render per second per part (a panel setting), paused while the tab is hidden and run when it is seen again. On by default; `->liveUpdates(false)` turns it off, `->liveUpdates(throttle: 5000)` slows it down.
- Two new broadcast events on the existing private channels, `ConversationStateChanged` and `ParticipantStateChanged`, carry only the conversation id and what changed. They go to the panel's events queue, after the response, and not for a rolled back change.
- New panel methods `liveUpdates()`, `hasLiveUpdates()` and `getLiveUpdatesThrottle()`. Republish the views you published to get the listeners.

### Loading and error states
- The messages of the banned list and the invite link list, and the page title of the chat pages, are translated (new keys in `lang/*/errors.php`; add them to published language files).
- Settings switches, reaction buttons, member actions, "load more", the new chat results and "reset link" are disabled while their request runs, so a double click cannot repeat or undo the action. Republish the views you published to get this.

### Fewer requests and renders
- Each message id is encrypted once per render instead of once per action, so a gzip-compressed chat response is 29 to 43 % smaller (measured with 10 and 20 messages). Published copies of `chat/partials/body.blade.php` keep working.
- Typing the name of a new invite link no longer sends a request at every pause. Republish `chat/group/links/create.blade.php` if you published it.
- Blocking a member, and "approve all" and "dismiss all" on join requests, no longer send a second refresh.
- **Host-visible:** saving a group name or removing its photo sends `refresh` to the chat and the chat list only, not to every component. A listener of your own for that global event no longer fires.
- An open chat is no longer rendered again for a broadcast event it ignores (your own message from another tab, a message already shown, a message request of another chat).
- The group description is saved once, when the field loses focus. The check button only closes the editor. Republish `chat/group/info.blade.php` if you published it; `saveDescription()` stays for published copies.

### Security and data safety: code review fixes
- Security: a message body that looks like an encrypted envelope (`wcenc:v1:…`) is shown as the text that was typed. It was decrypted if it was ciphertext of your `APP_KEY`. Only `meta.encryption`, which the package writes with every body it encrypts, now marks a body as encrypted. **Host-visible:** `WirechatEncryption::decryptStringFromStorage()` returns a value without that meta unchanged (`decryptString()` still decrypts it), `encryptStringForStorage()` treats its input as plain text, and a ready-made envelope assigned to `$message->body` is stored as text. A stored row that has an envelope but no `meta.encryption` (for example after code replaced `meta` on an encrypted message) is now shown encrypted: it cannot be told apart from typed text. Restore such a row by setting `meta.encryption` to `{"v":1,"compression":"none"}` once you know where it came from.
- "Delete for me" on a message of a pending message request no longer deletes it for the recipient too.
- Parallel requests take turns, on SQLite too: accepting and dismissing a message request (the loser no longer deletes an accepted conversation; `dismissMessageRequestFor()` returns null then), approving and dismissing a join request, two join requests of one user, releasing pending message slots, and banning while the member rejoins. Approving or dismissing a join request closes every pending request of that user. **Host-visible:** the losing action answers 404, and `acceptMessageRequestFor()` and `dismissMessageRequestFor()` no longer trust a loaded `messageRequests` relation.
- Two requests creating a group's primary invite link at once no longer leave two, and "reset link" revokes every active primary link of the panel.
- A database that stays locked through the retries shows a "busy" toast in the group dialogs instead of an error page, and "approve all" goes on with the other requests. New translation key `wirechat::errors.busy`.
- The "send invite link" dialog refuses a link that was revoked, has expired or used up (410), or belongs to another panel (404).
- A group member whose user account was deleted no longer breaks the member list; it is shown as "User" and can be removed, banned and unbanned. Republish `chat/group/members/list.blade.php` if you published it.
- Sending or receiving a message after jumping to an older one no longer leaves a permanent gap: your own message reloads the latest messages, an incoming one waits for "load newer".
- Deleting a message for everyone is now broadcast on the current panel's channel instead of the default panel's, so other people in a second panel see it disappear.
- **Host-visible:** the "new chat" dialog answers 403 on a panel without `createChatAction()`, and the "new group" dialog without `createGroupAction()` or with `groups(false)`. Before, only the button was hidden. A button you add yourself (also with `createChatAction` set on the chat list component) needs the action enabled on the panel.
- A message that arrives while you read older history stays unread until you load up to it.
- The widget no longer fails with "Invalid Livewire child tag name" when it rerenders with a chat open and the emoji picker on. Republish `chat/chat.blade.php` if you published it.
- Deleting a group conversation now deletes the group as a model, so its cover, the cover file and its invite links go too; removing a group photo deletes the file. Files and rows already left behind are not cleaned up.
- **Host-visible:** the pending message limit and the cooldown after a dismissal are the strictest of all registered panels with `messageRequests()`, whichever panel the request comes from. `createConversationWith()` now returns null, like `sendMessageRequestTo()`, for a sender the other person dismissed within the cooldown, unless they already have a conversation.
- Saving a message no longer turns an empty, broken or JSON-null `meta` into SQL NULL, and a `meta` that holds a number, string or boolean no longer throws a TypeError. With encryption on, saving a new body still replaces such a value, because the envelope has to be stored.
- `%` and `_` typed into the chat, member and default user searches now match themselves instead of acting as wildcards. A `searchUsersUsing()` callback is unaffected.
- Asking for a participant without global scopes no longer throws when the relation is loaded. A message whose reply you deleted for yourself is kept as deleted instead of removed for good. The recipient of a pending request can jump to a quoted message. A like, edit or invite send that fails no longer uses up a pending-request slot. `AttachmentResource` no longer swaps `attachable_id` and `attachable_type`. **Host-visible:** the send and open-chat rate-limit keys include the user morph type (`send-message:{type}:{id}`), and `wirechat:upgrade-morph-columns` exits with a failure on SQLite when a column needs converting, instead of reporting success, and leaves `varchar` columns alone.

### Fixes: group admin, drawers, group info, chat list and query counts
- `dismissAdmin` only demotes and `makeAdmin` only promotes. Both toggled, so a stale dialog could make a participant an admin. Code that relied on the toggle needs to call the other method.
- Security: the chat and chat list drawers drop a `panel` argument that names no registered panel, as the modal already did.
- Group info recounts members when it rerenders.
- The chat list keeps its loaded chats on `refresh`, `refresh-chats` and new message notifications, instead of going back to the first 10.
- Saving a group name no longer saves the description too. Republish `chat/group/info.blade.php` if you published it.
- Loading more members, the add member, send invite and new group searches, and the banned list no longer run more queries the more rows they show.

### Security: Livewire 4.4.13 or newer is required
**Requires `livewire/livewire` ^4.4.13** (was ^4.0), so that an application cannot install a release with a published advisory: [GHSA-vw9g-2c4c-g767](https://github.com/advisories/GHSA-vw9g-2c4c-g767) (below 4.4.9), [GHSA-mhf7-xp6r-6qrc](https://github.com/advisories/GHSA-mhf7-xp6r-6qrc) (4.3.0 to below 4.4.8) and [GHSA-g3hc-697w-wm82](https://github.com/advisories/GHSA-g3hc-697w-wm82) (up to 4.3.3). If Composer cannot update, run `composer update wirechat/wirechat livewire/livewire`.

### Accessibility: text contrast meets WCAG 2.2 AA
Text now reaches 4.5:1 with the default colours, in light and dark. Mostly one shade darker (light) or lighter (dark) for muted, primary and error text, and input placeholders.

- White text sits on `primary-600` instead of `primary-500`: primary buttons, the invite page button, join request badges and, with `colorTone(ColorTone::Solid)`, your own messages in light mode (`--wc-primary-tone-bg` is now `var(--wc-primary-600)`).
- Primary buttons darken to `primary-700` on hover instead of fading.
- File and group invite cards inside a solid bubble darken it instead of lightening it.
- **Custom colours:** brand text and solid surfaces use your `primary` shades 600 and 400 where they used 500. A full palette is unchanged otherwise. If you pass shade 500 without 400, 600 or 700, the missing ones are now mixed from your 500 (before: the default blue). Contrast with your own colours depends on them.
- Published views keep their old classes until you republish them.
- Run `npm run build` (or your own Tailwind build) to get the new classes.

### Security: a forbidden attachment answers like a missing one
A signed-in user now gets **404** (was 403) for an attachment they may not have: not a member of the conversation, a file hidden by a pending message request, or no access to the panel. The answer is the same as for an id that does not exist, so attachment ids cannot be probed. This applies to the protected attachment route and to the `download` action. A guest still gets 401. Application code or tests that expect 403 here need updating.

### Security: the panel a visitor picks no longer lifts message-request protection
Panels are chosen by the client (`?panel=`, component arguments), and several panels share the same conversations. While a request is pending, its rules now come from any registered panel with `messageRequests()` when the current one has them off:

- **Pending message limit:** a sender can no longer send past it from a panel without requests. The strictest limit among the panels with requests applies.
- **Deleting the chat:** the pending thread is kept in every panel, so the limit cannot be reset.
- **Attachments:** a pending recipient who was added as a participant by application code still gets no files. A recipient who is not a participant never got them, through any panel.
- The attachment route and `openWirechatModal` no longer load a `PanelProvider` class named by the visitor. An unregistered panel counts as the default panel.

With no panel using message requests, nothing changes.

### Form requests on the package's HTTP routes
The attachment and invite routes validate and authorize in `Http\Requests\ShowAttachmentRequest` and `Http\Requests\InviteRequest`. The move itself changes no address, response code or redirect (for the attachment 404, see above).

- **Subclasses of the controllers:** `AttachmentController::show()` now takes `ShowAttachmentRequest $request`; `InviteController::show()` and `join()` take `InviteRequest $request`, without the `$attachment` / `$token` argument. The protected `InviteController::resolveInvite()` is gone.
- The attachment is looked up with Laravel's `model()` request helper (added in Laravel 13.44, covered by the existing ^13.47 requirement), using the configured attachment model. Invites are looked up by token; the helpers only look up primary keys.
- `FormRequest::failOnUnknownFields()` in an application does not apply to these two requests.
- The demo's sign-in forms use form requests too (`app/Http/Requests/Auth`, not distributed).

### Typed JSON columns
Five models expose their structured JSON column as a value object, under a second attribute (`Casts\AsTypedColumn`). **`data` and `meta` are unchanged:** same casts, same arrays, same stored format, no migration.

| Model | Attribute | Value object | Column |
| --- | --- | --- | --- |
| `Setting` | `typed_data` | `Settings\UserSettings` | `data` |
| `Attachment` | `typed_meta` | `Support\AttachmentMeta` | `meta` |
| `Message` | `typed_meta` | `Support\MessageMeta` | `meta` |
| `MessageRequest` | `typed_data` | `Support\MessageRequestData` | `data` |
| `JoinRequest` | `typed_data` | `Support\JoinRequestData` | `data` |

- Reading always returns an object; for an empty or unreadable column it holds nothing (settings: the defaults). It is a copy: assign it back to change the column, for example `$s = $setting->typed_data; $s->sound_enabled = false; $setting->typed_data = $s;`. Assigning equal data writes nothing.
- Assigning takes the value object, an array or `null`. Keys a value object does not know are kept when assigning it. (Saving through the settings screens or `Wirechat::settings()` tooling still writes only the changed settings and deletes the row when all are default, as before.)
- The attributes are not fillable: `create()`, `update()` and `fill()` ignore them by default. Assign the property or use `forceFill()`, or pass `data` / `meta`.
- The new attributes are not part of `toArray()` or JSON, so API responses and broadcasts are unchanged.
- **Reserved names:** a model override with its own column, accessor or relation called `typed_data` / `typed_meta` collides with these.
- Model overrides keep them when they redeclare `$casts`, and may cast `data` / `meta` differently.
- `UserSettings` implements `Contracts\TypedColumn` and has `changed()`, the non-default values.
- Fixed: sending to a pending message request failed when its `data` held JSON that is not an object or list.

### Queued work: permanent errors fail at once, temporary ones are retried

**Requires `laravel/framework` ^13.47** (was ^13.0).

| Queued work | Attempts | Backoff (seconds) | Permanent error |
| --- | --- | --- | --- |
| `Jobs\NotifyParticipants` | 3 (was 1) | 2, 5 | fails on the first attempt |
| `Jobs\BroadcastMessage` | 3 | 5, 15 | fails on the first attempt |
| `Jobs\DeleteConversationJob` | 3 | 10, 60 | fails on the first attempt |
| `Jobs\DeleteExpiredMessagesJob` | 3 | 60, 300 | fails on the first attempt |
| `Events\MessageCreated`, `MessageUpdated`, `MessageReactionUpdated` | 3 | 2, 5 | **retried too** (see below) |
| A subclass of `Notifications\NewMessageNotification` that implements `ShouldQueue` | 3 | 10, 60 | fails on the first attempt |

- **Permanent** (`Jobs\Support\QueueFailure::isPermanent()`): PHP errors, `LogicException` (not a lost database connection), `JsonException`, authorization, missing model, no panel, Pusher configuration errors and HTTP 4xx except 408, 425 and 429. Everything else is temporary.
- **Broadcaster errors are treated as temporary.** Laravel's Pusher, Reverb and Ably broadcasters report bad credentials and an outage with the same `BroadcastException`, with no status, so a misconfiguration is retried until the attempts are used up.
- **Broadcast events cannot fail early.** `FailOnException` needs a job that has `fail()`, which Laravel's `BroadcastEvent` does not. The events marked `ShouldBroadcastNow` (`MessageDeleted`, `MessageRequestUpdated`, `NotifyParticipant`) are not queued at all. The package has no queued listeners.
- `NewMessageNotification` itself is still not queued and is sent as before. In a queued subclass these settings cover building the notification; the broadcast channel then queues Laravel's own event, which has none of them.
- A job whose model was deleted before it runs still fails or is dropped by Laravel itself, without `failed()` being called.
- These values replace the worker's `--tries` and `--backoff` for the work listed. Queue names still come from the panel's `messagesQueue()` and `eventsQueue()`.
- `failed()` logs "Wirechat queued work failed." with ids, panel, queue, attempt, exception class and code, never the message text or the exception message. The `failed_jobs` table still stores the full exception, as Laravel always does.
- On the `sync` queue nothing is retried and callers receive the same exception as before. The only addition is the log entry.
- `NotifyParticipants` remembers, in the default cache store, whom a failed attempt already notified, so a retry does not notify them again.
- `DeleteConversationJob` now deletes in one database transaction, so a retry can finish a failed cleanup. A rollback restores the database rows, not attachment files already removed from disk.
- **Subclasses:** `middleware()` and `failed(?Throwable $exception)` are new methods on the jobs, and `failed()` on the three events. A subclass that already declares one with an incompatible signature (for example `failed(Throwable $e)`) must adjust it. `NewMessageNotification` adds `middleware(object $notifiable, string $channel)` and `failed(?Throwable $exception)`. A subclass keeps its own `$tries`, `$backoff` or `backoff()`.

**The 60 second limit of `NotifyParticipants`**
- Fixed: the job never applied its age limit, because Carbon 3 returns a signed difference and the job computed it backwards.
- **Behaviour change.** The limit now runs for the first time. A job whose first attempt starts more than 60 seconds after its message was created (delayed, or waiting behind a busy or stopped worker) deletes itself, logs an error and notifies nobody. No `NotifyParticipant` event is dispatched for it, so application listeners of that event no longer receive old messages. Broadcasts of messages older than a minute were already suppressed by the event's `broadcastWhen()`. If the log shows "Participants not notified", check that a worker is running the panel's events queue.
- A retry never silently drops: if the next attempt would start too close to the limit, the job fails with the original error, and a retry that a busy worker starts too late fails too. Both appear in `failed_jobs`. `BroadcastMessage` does the same. A timeout fails the job.

### Views and styles
Details: `docs/MODERNIZATION_PLAN.md`.

- Fixed: `@wirechatAssets` and `@wirechatStyles` built their output while the view was compiled, so the notification script (user id and type, locale, texts) and the colours of whoever compiled the view were served to everyone. Both now run on every request, and `panel:` is honoured (before, the default panel was always used).
- Fixed: the back and close buttons of the settings drawers, message requests and invite dialogs did nothing (a regression within this unreleased version: `Livewire.on()` does not receive Alpine's `$dispatch()`).
- The package views have no `@php` blocks. View composers prepare the variables of the partials and of the components' own views. Variable names are unchanged. A subclass whose `render()` returns a package view keeps working, and a value its `render()` passes wins over the package's (except `$group` of the group info view, which is always the conversation's current group).
- Fixed: the chat info drawer (full page) closed whenever the chat rendered again, for example on a new message or when the group name was saved.
- New components: `switch`, `checkbox-switch`, `search-input`, `member-chip`, `selection-mark`, `upload-remove`, `settings-header`, `member-history-header` (`docs/COMPONENTS.md`).
- `app.scss`: declarations that used undefined variables are written as their computed value or removed. Eight unused utilities (`start-0`, `end-0`, `shrink`, `origin-top` and variants) are no longer generated from the package's sources.

**After updating, run `php artisan view:clear`:** views compiled before still contain the old directive output.

**Published views:** an unchanged published copy keeps working. A published copy is not changed by the update; republish it to get the new components.

**Breaking for customised published partials.** A composer now sets its variables on the partial, replacing anything your view passed to `@include` under the same name. This affects a partial you edited to read, or default (`$homeUrl ?? ...`), a passed value. (An unchanged old copy computed these values itself and already ignored what was passed.) Upgrade: pass your value under a different name and read that, for example `@include('wirechat::livewire.chats.partials.header', ['myHomeUrl' => $url])` with `{{ $myHomeUrl ?? $homeUrl }}` in the partial. The names set, per partial:

| Partial | Variables |
| --- | --- |
| `chat.partials.body` | `previousMessage`, `authIsAdmin`, `canPostMessages`, `hidesAttachments`, `copyEnabled`, `downloadEnabled`, `editEnabled`, `hasReactions`, `reactionEmojis`, `messageRows` |
| `chat.partials.message` | `isSameAsNext`, `isNotSameAsNext`, `isSameAsPrevious`, `isNotSameAsPrevious`, `groupInvitePreview`, `inviteToken`, `encryptedInviteLink`, `canParseMessageUrls`, `body`, `segments`, `hasVisibleSenderName`, `hasSolidColorTone` |
| `chat.partials.header` | `group`, `canReviewJoinRequests`, `pendingJoinRequestsCount`, `hasMessageRequests`, `hasActiveMessageRequest`, `conversationActionId`, `chatsRoute` |
| `chat.partials.footer` | `hasEmojiPicker`, `floatingEmojiPicker`, `authIsAdmin` |
| `chat.partials.image` | `imageWidth`, `imageHeight`, `imageOrientation`, `imageFrame` |
| `chat.partials.file` | `fileExtension`, `fileIconExtension`, `usesSolidOutgoingTone` |
| `chat.partials.group-invite` | `hasVisibleSenderName` (a passed value is kept), `usesSolidOutgoingTone` |
| `chats.partials.header` | `hasSettings`, `hasMessageRequests`, `pendingMessageRequestsCount`, `canCreateGroups`, `hasHeaderMenuActions`, `homeUrl` |
| `chats.partials.list` | `unreadIndicatorType`, `conversationRows` |

The composers of `body`, `message`, `header` and `footer` under `chat.partials` need the rendering component to be `Chat` or a subclass, those of `chats.partials.header` and `list` need `Chats` or a subclass. Including one of these partials from any other component now throws a `LogicException`.

### Performance
Numbers and the measurement script: `docs/PERFORMANCE_REPORT.md`.

- Chat: reply, sender and attachment relations of the loaded messages are loaded once per request, not once per loaded day. Replies to a message without text no longer run a query each.
- Members and past members are restored in one query instead of one or more per person. Both properties are now always Eloquent collections.
- The chat list no longer loads the members of groups.
- The join dialog and the invite page load only the members they preview. The join dialog keeps its member count after an action. Both previews are now ordered by participant id (before, the order was unspecified).
- `download()` and `downloadMessageAttachment()` no longer re-render the component.

**Package index upgrade**

Review the pending migrations and the actual index definitions first. Fresh copies of the three index migrations reuse compatible leading keys, detect incompatible names before creation and mark the indexes they create. Their reversals retain unmarked host indexes, including unique keys. Keep the matching package code installed to run these migrations. Previously published files still run their original code. In particular, the two older files could remove a same-named host index on rollback. Check those files before reversing any batch.

```bash
php artisan vendor:publish --tag=wirechat-migrations
php artisan migrate
```

`2026_12_25_000002_add_wirechat_performance_indexes` adds indexes on `groups.conversation_id`, participants `(participantable_id, participantable_type)`, messages `(conversation_id, created_at, id)` and `messages.reply_id`. It changes no rows. Allow time for index builds and locks on large tables. The package works without it.

`2026_12_25_000003_add_wirechat_lookup_indexes` adds indexes on actions `(actionable_id, actionable_type, type)`, `messages.participant_id` and `message_reactions.participant_id`, the same way. On SQLite without `ANALYZE`, with 10,000 "delete for me" rows from other conversations and 1,000 messages of history, opening the chat list took 4.2 s of SQL without the first one and 12 ms with it.

`2026_12_26_000002_add_wirechat_group_lookup_indexes` adds `participants (conversation_id, exited_at, id)` and `join_requests (joinable_id, joinable_type, status, created_at, id)`. Pending review now uses descending id to break creation-time ties. The membership check for deleting a group can stop on the first other active non-owner. The history, latest-message and unread-list queries use the existing time index. MariaDB retains its joined unread count even through the MySQL driver.

Allow for index build space and writer locks. When scheduling an online build separately, inspect the catalog after any timeout. A failed PostgreSQL concurrent build can leave an invalid index with the requested name.

Index-only rollback preserves rows. Rolling back `2026_12_25_000001` drops every reaction. A full rollback drops package tables. On SQLite, the revised messages reversal builds a temporary partial reply index to keep the self-reference searchable until table removal. Older published copies can still take much longer on large histories. See `docs/audit/phase-07/36-deployment-runbook.md` in the verification workspace.

The optional `wirechat:upgrade-morph-columns` command is separate. Its `--dry-run` now leaves the schema unchanged. Conversion covers selected actions and attachment columns, skips existing text, and refuses incompatible PostgreSQL parent types before the first change. It leaves `participants.participantable_id` unchanged.

**Check after updating:**
- Published or custom views that read `$conversation->participants` of a group in the chat list, the join dialog or the invite page now load it on first use (an error with `Model::preventLazyLoading()`).
- A subclass that overrides a download method needs its own `#[Renderless]`, and one that relied on a re-render after a download no longer gets it.

### Repository layout (contributors)
- The `workbench/` folder is gone. The repository root runs a Laravel application around the package. The application is excluded from distribution archives and publication.
- Old to new: `workbench/app` to `app` (namespace `App\`; `WorkbenchServiceProvider` is now `DemoServiceProvider`), `workbench/routes/web.php` to `routes/app.php`, `workbench/resources/views` and `workbench/lang` to `resources/demo/`, `workbench/resources/css/app.scss` to `resources/css/demo.scss`, `workbench/database/migrations` to `database/demo-migrations`, `workbench/scripts` to `scripts`. `package.json` and `vite.config.js` are in the root.
- `vendor/bin/testbench serve` and `composer build` are gone; use `php artisan`.
- The demo reads `WIRECHAT_DEMO` through `config/demo.php` (not distributed), so `php artisan config:cache` no longer switches it off.
- The development-only factories of the package models moved to the `Wirechat\Wirechat\Database\Factories` namespace (`database/package-factories`).
- An existing demo database stores `Workbench\App\Models\User` in its `*_type` columns. Change these to `App\Models\User`.

### Security
- Join requests and invite links ask your `GroupPolicy` (`manageJoinRequests`, `manageInvites`, and `inviteViaLink` for the invite panel) instead of checking the admin role. The default policy answers as before.
- `Info::deleteGroup()` is refused unless the panel has `deleteChatAction()`, which the button already required. Code that calls it on a panel without the action must enable it.
- `Chat::loadMessages()` no longer returns the loaded messages. Livewire sent that return value to the browser, including user attributes, read timestamps and attachment paths that the chat itself hides.
- Sending now enforces the panel: media and files are refused (403) unless `hasMediaAttachments()` / `hasFileAttachments()` is true, and `sendLike()` is refused unless `hasHeart()` is true.
- Group actions now ask your `GroupPolicy`: `manageAdmins` (promote and dismiss admins), `manageMembers` (remove, ban, lift bans, past and banned members), `managePermissions` and `deleteGroup`. The default policy answers as before.
- `Chat::$chunk`, `Chat::$canRespondToMessageRequest`, `perPage` of `Members`, `PastMembers` and `ListLinks`, and `Requests::$visibleRequestCount` of group join requests are `#[Locked]`.
- `Chat::canPostMessages()` answers `false` for any participant but the signed-in user's own, and `Members::canMessageParticipant()` answers `false` for participants of other conversations.

**Check after updating:**
- Custom views or code that upload or send likes need the panel to enable them: `->attachments()`, `->mediaAttachments()`, `->fileAttachments()` or `->heart()`. The heart is off by default.
- A `GroupPolicy` of your own, or a `Gate::before` callback, now decides the group actions above for members, so it can allow as well as refuse them. For the member, admin, permission and delete buttons the package views still go by role; invite and join-request entries ask the policy.
- Someone other than the owner who is allowed `deleteGroup` can delete the group once no other members are left, while the owner is still in it.
- If you override one of the locked properties in a subclass, repeat `#[Locked]`. Views can no longer change them with `$set` or `wire:model`.
- PHP code that used the return value of `loadMessages()` should read `$loadedMessages` instead.

### Breaking: assets are self-hosted, publish them
The emoji picker (formerly from jsDelivr, with its emoji data) and the Figtree font (formerly from fonts.bunny.net) are now served by your application. Run this once after updating, or the emoji picker stays empty:

```bash
php artisan vendor:publish --tag=wirechat-assets --force
```

- The files are prebuilt in `dist/` and published to `public/vendor/wirechat`; they are also tagged `laravel-assets`. `wirechat:install` publishes them.
- If you published the views (`wirechat-views`), your copies still load from the CDNs until you republish or edit them (`layouts/app.blade.php`, `livewire/chat/chat.blade.php`, `livewire/chat/partials/footer.blade.php`).

### Breaking: minimum versions
- PHP 8.6 or newer is required. The package no longer installs on PHP 8.2 to 8.5.
- Only Laravel 13 and Livewire 4 are supported. Laravel 11 and 12 and Livewire 3 were dropped.
- `Chat::_finishUpload()` is no longer overridden (it only served Livewire 3); Livewire's own `WithFileUploads` method is used, and the protected `isLivewireThree()` and `livewireFinishUpload()` methods are gone.
- UUID conversation keys are always UUIDv7.
- Class constants are typed. A subclass that redeclares `Attachment::GENERIC_MIME_TYPES`, `IMAGE_EXTENSIONS`, `VIDEO_EXTENSIONS` (`array`) or a panel `*_ROUTE_NAME` (`string`) constant must declare the same type, or PHP stops with a fatal error.
- Code was modernised for the new minimum (typed constants, `#[\Override]`, `AttachmentMeta` is a `readonly` class, partial application and `clamp()`).

### Livewire 4 idioms
Component names, event names, mount arguments and channel names are unchanged.

- Event listeners are declared with `#[On]`. `getListeners()` remains only for broadcast channels that depend on the panel's settings or the signed-in user (`Chat`, `Chats`, `Requests`); the `$listeners` properties are gone.
- **Breaking if you extend a component:** a method you override loses its listener unless you repeat its `#[On]` attribute, and overriding `$listeners` or `getListeners()` no longer removes the listeners declared with `#[On]`.
- Fixed: the group description is saved again when its field loses focus. Livewire 4 changed `wire:model.blur` to no longer send a request by itself. If you published this view, use `wire:model.live.blur`.

### Breaking: the stylesheet is SCSS
`resources/css/app.css` of the package was removed; it is now `resources/css/app.scss`. An application that still imports the old file fails to build after the update.

Migrate by editing one line of your stylesheet:

- Tailwind entry `resources/css/app.css` (the Laravel default), no Sass needed:
  `@import '../../vendor/wirechat/wirechat/resources/css/app.scss';`
- Your own SCSS entry: see "Stylesheet" in the README. Set `wirechat.stylesheet` to its path so that the package layout loads it.

A new run of `php artisan wirechat:install` also rewrites the import, but it is the whole installer: it publishes the migrations again, runs `storage:link`, and asks before overwriting the config and the `chats` panel provider (answer "no" to both, or you lose your changes). It creates that provider if your panel has another name.

### Interface
- Alignment fixes across the chat, drawers and dialogs; dialog titles are centred and long sender and file names are shortened.
- The embeddable widget switches between one and two columns by its own width (container queries), not the window's.
- Image messages with stored dimensions take the shape of the image, without bars around it (images without them look as before).
- Demo only: logo and favicon (`public/brand/`), and icons with a show-password button on the sign-in pages.

### Security
- A signed-in user could make the modal, drawer or widget mount any Livewire component with chosen arguments. Their component lists can no longer be written from the browser.
- Removed, banned and exited members could keep posting from an open tab. Muted members could post, and a custom `sendMessage` policy was skipped for new messages and likes.
- A group admin could delete messages of other conversations, including private chats.
- Outsiders could list the members of any group and read the names of groups through the chat list.
- Any member could rename a group or change its description and photo.
- The browser could switch a component to another panel, and `canAccessWirechatPanel()` was not applied to broadcast channels or components.
- The group member limit was not applied to new groups, joining by link, approving join requests or `addParticipant()`.
- An avatar URL could run script in the page.
- Open group dialogs now re-check the user's role on every request.
- A join request can no longer be approved once its invite link is revoked, expired or used up, and two people can no longer take the last use of a link.
- Disabling `deleteChatAction()` now also blocks the call behind the button.

### Added
- `maxMessageLength()` panel option (default 1700 characters) for new and edited messages.
- `wirechat.rate_limits` config for new chats, invite links sent, new groups and joins through links.
- `wirechat.storage.protect_attachments` config (off by default) to serve message attachments only to members of the conversation.
- `Access::panel()`.

### Behaviour changes
- `GroupPolicy::editGroupInfo()` now returns `true` only for admins, or for members when the group allows them to edit its information. Custom policies that call the parent are affected.
- `addParticipant()` and `join()` abort with 422 when the group is at `maxGroupMembers()` (default 50), also when called from your own code.
- The member limit counts the owner. A new group can hold the owner and `maxGroupMembers() - 1` others, and the add-members counter includes the owner.
- Users rejected by `canAccessWirechatPanel()` get 403 from components. The widget renders empty for them instead.
- The member list component requires membership.
- `deleteForEveryone()` and `deleteForMe()` only accept messages of the open conversation.
- `deleteChat` on the chat info panel returns 403 unless `deleteChatAction()` is enabled.
- Livewire properties that hold component lists, the panel, chat and dialog state are `#[Locked]`. Tests or code that set them from the browser now fail.
- Join requests left pending behind a reset or revoked link can only be dismissed.
- Messages and edits longer than 1700 characters are rejected on the server. Raise `maxMessageLength()` if your published views allow more.
- The new rate limits are on by default: per minute 30 new chats, 30 invite links, 10 new groups and 10 joins through links.
- `addParticipant()` and `join()` use the limit of the current panel, or of the default panel where there is none, such as jobs and commands.
- A user who loses access while a chat or group dialog is open gets 403 on the next request.
- The distribution archive no longer includes `public/`, `tests/`, the demo application and `testbench.yaml`.

### Added
- Added notification settings toggles for turning all notifications off and for notification sound; the realtime notification payload now includes a `sound` key.
- Added a read receipts privacy setting that omits a participant's `conversation_read_at` from data shared with other users.
- Added message actions, each off by default: `copyMessageAction()`, `downloadAttachmentAction()`, `editMessageAction()` and `messageReactions()` (with `reactionEmojis()`).
- Added `MessageUpdated` and `MessageReactionUpdated` broadcast events.
- Added the `message_reaction` model override and the `message_reactions` table. Publish and run the new migration before enabling `messageReactions()`.
- Added `maxPendingRequestMessages()` (default 3) and `messageRequestCooldownDays()` (default 7) panel options for message requests.

### Changed
- Message action buttons can now be reached with the keyboard and are visible on touch devices.
- With message requests enabled, only people who share a private chat with the user can be added to a group. Invite links and join requests work as before.
- With message requests enabled, a pending recipient sees a placeholder instead of attachments and invite group covers, and cannot download files until accepting.
- With message requests enabled, a sender can post a limited number of messages to a pending request (a changed edit counts as one), and must wait before sending a new request to someone who dismissed one. `sendMessageRequestTo()` returns `null` during that wait. `sendMessageTo()` is not limited.

### Removed
- Removed the `wirechat:upgrade-namespace-to-v0.3x`, `wirechat:upgrade-to-v0.3x` and `wirechat:activate` commands.

### Fixed
- `attachments()`, `fileAttachments()` and `mediaAttachments()` now evaluate closures. Before, `attachments(fn () => false)` enabled uploads and a closure passed to only one kind never did.
- File uploads are checked in the browser against `fileMaxUploadSize()` instead of `mediaMaxUploadSize()`.
- Sending an invite link to several people, some of whom are skipped, now reports both the sent and skipped counts. Before, the warning replaced the success message.

---

## [v0.6.0](https://github.com/wirechat/wirechat/releases/tag/v0.6.0) - 2026-07-19

### Added
- Added message requests for approval-first private conversations, including request drawers, pending-message handling, realtime request updates, and panel feature flags.
- Added group invite links, join requests, lobby and request-management screens, past-member handling, banned-member flows, and related translations.
- Added user notification settings, security and privacy settings, and per-user Wirechat settings storage.
- Added configurable message encryption with message metadata storage and encryption payload handling.
- Added panel controls for color tone, route registration, mount URLs, conversations query customization, message actions, group invitations, settings, and user search behavior.
- Added attachment metadata handling, secure attachment download helpers, and richer media attachment rendering.
- Added PHP 8.5 and Laravel 13 test coverage, package templates, discussion templates, Dependabot config, and contributor setup documentation.

### Changed
- Dropped Laravel 10 support.
- Improved chat and widget stability by reducing unnecessary chat-list refreshes, keeping widgets responsive, and polishing empty states.
- Refined group member, invite, join-request, and permission management UI.
- Improved message bubble typography, wrapping, tinting, media layout, sticky dates, and outgoing-message text weight.
- Hardened participant, sendable, and auth resolution so applications can customize their Wirechat user model more safely.
- Improved notification setup guidance, generated panel defaults, and package installation behavior.

### Fixed
- Fixed navigation background flashes and unused navigation background fallbacks.
- Fixed invite-link action rendering, invite redirects, copy actions, and group join approval flows.
- Fixed unavailable private messaging states and locked recipient privacy checks.
- Fixed member action menus, selected-member removal after search, and group membership authorization errors.
- Fixed chat rendering boundaries, media attachment rendering, immutable chat date formatting, link parsing tests, and long message-request migration index names.
- Fixed Blade action argument rendering and auth handling for direct conversation query calls.

---

## [v0.6.0-beta2](https://github.com/wirechat/wirechat/releases/tag/v0.6.0-beta2) - 2026-07-19

### Changed
- Refined outgoing chat message bubbles so messages sent by the authenticated user use normal text weight while incoming messages keep their existing emphasis.

---

## [v0.5.5](https://github.com/wirechat/wirechat/releases/tag/v0.5.5) - 2026-04-09

### Added
- Improved message link handling for email addresses, whitespace-preserving rendering, and dedicated link message parsing.
- More resilient unread indicator updates across active chat lists.

### Changed
- Localized grouped chat dates and relative timestamps.
- Improved member action dropdown behavior so menus switch cleanly instead of stacking.
- Smoothed initial chat scroll behavior and refined chats input spacing.

### Fixed
- Prevented delete-for-everyone from rehydrating removed messages and causing 404s for other participants.
- Fixed realtime unread indicator sync and tightened `loadMore` and scroll stability in chat and chats-list views.

---

## [v0.5.4](https://github.com/wirechat/wirechat/releases/tag/v0.5.4) - 2026-04-06

### Added
- Configurable unread indicator APIs and reactive chat preview badges.
- Configurable message link parsing with allowed TLD defaults and message-body URL parsing.

### Changed
- Renamed the link parsing configuration to `message_links` and the internal parser to `parseMessageUrls`.

### Fixed
- Kept the widget chat drawer mounted across refreshes.
- Fixed undefined media handling and message action styling regressions.

---

## [v0.5.3](https://github.com/wirechat/wirechat/releases/tag/v0.5.3) - 2026-03-27

### Fixed
- Fixed the send message action button background color.

---

## [v0.5.2](https://github.com/wirechat/wirechat/releases/tag/v0.5.2) - 2026-03-27

### Added
- Widget wrapper UI props and refreshed dark palette options.

### Changed
- Added Laravel 13 compatibility and aligned upload finalization with Livewire 4.
- Refactored model boot hooks to use `booted()` and renamed component style properties for consistency.

### Fixed
- Preserved image attachment detection for Livewire 3 and 4 uploads.
- Fixed modal and drawer layering plus scroll blocking when widgets or overlays are open.

---

## [v0.5.1](https://github.com/wirechat/wirechat/releases/tag/v0.5.1) - 2026-03-24

### Added
- Panel chat actions now support custom icons and icon attributes.
- Improved tooltip accessibility, focus handling, and mobile touch support in header actions.
- Added cursor-pagination coverage plus configurable service model resolution and storage disk env support.

### Changed
- Improved chats list pagination, rerender behavior, and responsive widget/sidebar interactions.
- Updated redirect-to-home handling and return controls for widget and mobile contexts.

### Fixed
- Fixed UUID-safe load-more ordering with deterministic cursor tie-breakers.
- Resolved icon rendering, attribute merge, and redirect rendering bugs in chats actions.

---

## [v0.5.0](https://github.com/wirechat/wirechat/releases/tag/v0.5.0) - 2026-01-30

### Changed
- Updated Wirechat to support **Livewire v4**.
- Improved internal component resolution for newer Livewire lifecycle behavior.
- Refined ChatWidget open/close handling for better stability.

### Fixed
- Updated and stabilized tests for Livewire v4.
- Fixed duplicate close events caused by multiple dispatches.

---

## [v0.4.1](https://github.com/wirechat/wirechat/releases/tag/v0.4.1) - 2026-01-29

### Fixed
- Fixed rollback logic so legacy `sendable_id` and `sendable_type` fields are restored correctly.

---

## [v0.4.0](https://github.com/wirechat/wirechat/releases/tag/v0.4.0) - 2026-01-29

### Changed
- Improved internal message sender handling using participants instead of polymorphic fields.

### Fixed
- Rollback now correctly restores legacy `sendable_id` and `sendable_type`.
- General bug fixes and stability improvements.

### Notes
- Compatible with **Livewire v3**.
- This line is maintenance-only (no new features).

---

## [0.3.0](https://github.com/namumakwembo/wirechat/releases/tag/0.3.0) - 2025-12-24

### Added
- Added `hasRoutes()` support so panels can opt out of automatic route registration.

### Fixed
- Hardened auth-user access checks around route registration for the stable 0.3.0 release.

---

## [v0.3.0-beta4](https://github.com/namumakwembo/wirechat/releases/tag/v0.3.0-beta4) - 2025-11-12

### Added
- A new feature `registerRoutes(bool|Closure $condition = true)` API on the Panel class.


---

## [v0.3.0-beta3](https://github.com/namumakwembo/wirechat/releases/tag/v0.3.0-beta3) - 2025-11-09

### Reverted

* Reverted migrations that changed `actionable_id`, `attachable_id` and `attachable_id` to string in their respective tables.

### Removed

* Excessive panel-related logging.

### Fixed

* Typos in CSS classes.

---

## [v0.3.0-beta2](https://github.com/namumakwembo/wirechat/releases/tag/v0.3.0-beta2) - 2025-09-30

### Added

* Command to publish a migration to update `actionable_id`, `attachable_id` and `attachable_id` to string in their respective tables.

---

## [v0.3.0-beta1](https://github.com/namumakwembo/wirechat/releases/tag/v0.3.0-beta1) - 2025-09-29

Transition from config-based to **Panel-based** settings for a cleaner, extensible way to define Wirechat environments.

### Added
- Introduced **Panels** as the new core system for managing chat environments (e.g., user, admin, support).
- New `ChatsPanelProvider` generator (`php artisan make:wirechat-panel`).
- `wirechat:upgrade-namespace-to-v0.3x` command to migrate `Namu\WireChat` → `Wirechat\Wirechat`.
- `wirechat:upgrade-to-v0.3x` command to migrate old `config/wirechat.php` to panel providers.
- `wirechat:upgrade-morph-columns` command to ensure polymorphic relations work with both UUID and bigint IDs.
- `WireChatUser` interface and `InteractsWithWireChat` trait for user models.
- TailwindCSS v4.0+ support.
- Panel-specific user search (`searchUsersUsing`) for flexible customization.
- Support for panel-based notifications with `NotifyParticipant` requiring panel IDs.

### Changed
- Attachment URLs now resolve storage/visibility from the current panel.
- Improved avatar component: falls back to SVG when image load fails.
- Migrated `searchChatables` logic from User model → panel-based search.
- Storage configuration moved from `attachments.*` keys to new `storage.*` keys.
- UUID configuration clarified with `uses_uuid_for_conversations` key.
- Accessor methods renamed with `wirechat` prefix (`getAvatarUrlAttribute` → `getWirechatAvatarUrlAttribute`, etc.).
- Renamed `Chatable` trait → `InteractsWithWireChat`.

### Deprecated
- Old `namu/wirechat` package (remove after upgrade).
- Legacy `attachments.*` config keys.
- Old `uuids` config key (replaced by `uses_uuid_for_conversations`).
- Old `Chatable` trait name (backwards-compatible for now).
- Legacy accessors (`getAvatarUrlAttribute`, `getProfileUrlAttribute`, `getDisplayNameAttribute`).

### Fixed
- Panel migration ensures existing `config/wirechat.php` customizations are preserved.
- Morph column upgrader ensures idempotent, safe migrations without breaking existing foreign keys.

---

## [v0.3.0-alpha2](https://github.com/namumakwembo/wirechat/releases/tag/v0.3.0-alpha2) - 2025-09-28

### Fixed
- Fixed flickering overflow in the group creation flow.

---

## [v0.3.0-alpha1](https://github.com/namumakwembo/wirechat/releases/tag/v0.3.0-alpha1) - 2025-09-28

### Added
- First alpha of the panel-based architecture, including panel providers, panel-aware search, and UUID migration tooling.
- Added emoji configuration options, language updates, and panel-aware route/channel resolution.

### Changed
- Moved attachment URL resolution and UI settings into the panel system.

### Fixed
- Fixed avatar fallback behavior and a broad set of panel migration and test stability issues.

---

## [v0.2.11](https://github.com/namumakwembo/wirechat/releases/tag/v0.2.11) - 2025-09-26

### Added
- Added French translations.

### Fixed
- Fixed long message text wrapping and minor translation cleanup.

-----

## [v0.2.10](https://github.com/namumakwembo/wirechat/releases/tag/v0.2.10) - 2025-05-22

### Fixed
- Fixed close button not working correctly when chat component is widget

-----

## [v0.2.9](https://github.com/namumakwembo/wirechat/releases/tag/v0.2.9) - 2025-05-15

### Fixed
- Added misssing closing tag in chat-list component

------

## [v0.2.8](https://github.com/namumakwembo/wirechat/releases/tag/v0.2.8) - 2025-05-04

### Added
- `uuids` configuration option to toggle UUIDs for new installations

### Fixed
- Improved handling of storage URLs when saving attachments

### Updated
- Encrypted parameter keys for Blade method actions to enhance security

---

## [v0.2.7](https://github.com/namumakwembo/wirechat/releases/tag/v0.2.7) - 2025-04-25

### Fixed
- Changelog tag links missing prefix 'v'
- Style: in new-group button to use correct/updated css variable
- Failing tests


---

## [v0.2.6](https://github.com/namumakwembo/wirechat/releases/tag/v0.2.6) - 2025-04-25

### Added
- New **Theme** documentation page.
- Support for defining CSS variables directly in a single `theme` configuration entry.

### Updated
- Theme system now uses the new CSS variable-based theming approach.
- Improved file storage logic to better support S3 and disk visibility handling.

---

## [v0.2.5](https://github.com/namumakwembo/wirechat/releases/tag/v0.2.5) - 2025-04-15

### Added
- `wirechat.attachments.disk_visibility` config option to determine if temporary URLs should be generated for private storage disks

### Updated
- Attachment upload now uses single file uploads to support S3 and similar disks that do not handle `temporary_uploaded_files` with multiple files

### Fixed
- PHPStan errors and improved code style with docblocks

---

## [v0.2.4-beta](https://github.com/namumakwembo/wirechat/releases/tag/v0.2.4-beta) - 2025-03-29

### Added
- Early Tailwind CSS v4 compatibility pass.

### Fixed
- Fixed the unwired description property regression.

---

## [v0.2.4](https://github.com/namumakwembo/wirechat/releases/tag/v0.2.4) - 2025-03-30

### Added
- support for Tailwind v4
---

## [v0.2.3](https://github.com/namumakwembo/wirechat/releases/tag/v0.2.3) - 2025-03-29

### Added
- Language file translation keys for labels
- Built-in validation translation keys
- Separate group info page for groups
- Empty search results message for the new chat component
- More tests

### Fixed
- Delete photo button incorrectly acting as a submit button while creating a group

### Updated
- includes folder to partials  in chats and chat directories

---


## [v0.2.2](https://github.com/namumakwembo/wirechat/releases/tag/v0.2.2) - 2025-03-15
### Updated
- Storeage url to use storage:disk()->url() instead of static url from database

---

## [v0.2.1](https://github.com/namumakwembo/wirechat/releases/tag/v0.2.1) - 2025-03-15
### Fixed
- Storage disk to support dynamic storage
### Added
- Tests for multiple storage support

---

## [v0.2.0](https://github.com/namumakwembo/wirechat/releases/tag/v0.2.0) - 2025-03-06
### Added
- Support for Laravel 12

---


## [v0.1.11](https://github.com/namumakwembo/wirechat/releases/tag/v0.1.11) - 2025-03-04
### Added
- Introduced native notifications feature for new messages
- New `notifications` key to wirechat configuration
 ```php
     'notifications'=>[
        'enabled'=>true,
        'main_sw_script' => 'sw.js',  // Relative to the public folder
     ],
```
- Added docs about notification

---

## [v0.1.1](https://github.com/namumakwembo/wirechat/releases/tag/v0.1.1) - 2025-02-17

### Fixed
- Fixed emoji picker styling in system dark mode.

---


## [v0.1.0](https://github.com/namumakwembo/wirechat/releases/tag/v0.1.0) - 2025-02-16

### Added
- New config variables:
  - `'guards' => ['web']`
  - `'layout' => 'wirechat::layouts.app'`
- Command for publishing views.
- Standalone Wirechat widget.
- Added/Improved documentation on:
  - Authorization
  - Core Components
  - Layout
  - Views
  - Contribution Guide
  - Extending Wirechat Components
- `belongsToConversation` middleware added to the `/chats` view route.

### Changed
- `NotifyParticipant` channel now uses an encoded type and ID to support mixed models in conversations.

  **Breaking Change:**
  If you previously listened to the `participant` channel, update to the new format:

  ```diff
  + userId = @js(auth()->id());
  + encodedType = @js(Namu\Wirechat\Helpers\MorphClassResolver::encode(auth()->user()->getMorphClass()));

  - Echo.private(`participant.${userId}`)
  + Echo.private(`participant.${encodedType}.${userId}`)
        .listen('.Namu\\Wirechat\\Events\\NotifyParticipant', (e) => {
           console.log(e);
      });
  ```

- `Folder Structure Reorganized `

  We have restructured the package folders to group related components and assets more logically. This improves view publishing and feature additions. If you have previously published or customized views, please re-publish them using the new command and update any file path references accordingly.


### Fixed
- Updated tests to fully support conversations with mixed models.
- Improved participant handling for different models.

### Updated
- Optimized code and queries for faster conversation loading.
- Updated brodcasting to use the guards provided in wirechat config the

---

## [v0.0.7](https://github.com/namumakwembo/wirechat/releases/tag/v0.0.7) - 2024-12-20
### Added
- Introduced `Actor` and `Actionable` traits for improved polymorphic relationship handling.
  - Added tests for `Actor` and `Actionable` traits.

### Fixed
- Resolved a bug that caused incorrect retrieval of the authenticated participant due to a missing `conversation_id` filter during retrieval.

### Updated
- Refactored migrations to use `unsignedBigInteger`. All polymorphic relationships now use unsignedBigInteger by default to maintain consistency across databases. This resolves a type mismatch issue found during testing on PostgreSQL.

**Note:** Running `php artisan view:clear` may be required to ensure the changes take effect.

---

## [v0.0.6](https://github.com/namumakwembo/wirechat/releases/tag/v0.0.6) - 2024-12-16
### Fixed
- Fixed error caused by missing import in chat blade due to typo.
  **Note:** Running `php artisan view:clear` may be required to ensure the changes take effect.

---

## [v0.0.5](https://github.com/namumakwembo/wirechat/releases/tag/v0.0.5) - 2024-12-11
### Fixed
- Fixed unread messages dot not appearing correctly.
  **Note:** Running `php artisan view:clear` may be required to ensure the changes take effect.

---

## [v0.0.4](https://github.com/namumakwembo/wirechat/releases/tag/v0.0.4) - 2024-12-8
### Added
- Issue template
- MIT license
- CODEOWNERS file to assign reviewers automatically

---

## [v0.0.3](https://github.com/namumakwembo/wirechat/releases/tag/v0.0.3) - 2024-12-04

### Changed
- Cleaned up composer and test compatibility for the early Pest 2 and 3 support matrix.

---

## [v0.0.2](https://github.com/namumakwembo/wirechat/releases/tag/v0.0.2) - 2024-12-04

### Changed
- Added Pest 3 compatibility and moved read tracking to participants.
- Improved chats query performance and loading transitions.

---

## [0.0.1](https://github.com/namumakwembo/wirechat/releases/tag/0.0.1) - 2024-11-30
### Added
- Introduced `Wirechat` package with the following features:
  - Basic chat functionality for private conversations.
  - Group Chats functionality.
  - Smart Deletes for:
    * Conversations
    * Messages
  - Messages: sending, receiving, viewing.
  - Published initial migrations for conversations and messages.
