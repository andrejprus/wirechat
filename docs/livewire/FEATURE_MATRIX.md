# Livewire 4 feature matrix: wirechat

Audited 2026-12-25 at commit 20c4713; line numbers refer to that state and may have moved. The audit was read-only: nothing was run in the project except `composer show/outdated/why` and searches.

Conventions
- "V" = `vendor/livewire/livewire`. "JS" = `V/dist/livewire.esm.js` (line numbers).
- Usage paths are relative to the project root and are in the shipped package unless marked (demo) or (tests).
- "Since" is 4.0 unless stated. It comes from the release notes and upgrade guide; where neither names the first version it was not checked against old tags.
- "Adopt: no" means no concrete problem in this code was found that the feature would solve.
- Nothing here was verified in a browser or by running tests.

## 1. Versions

- Installed: **v4.4.13** (commit d51410a, released 2026-12-14). `composer why`: required by wirechat/wirechat as `^4.0`.
- Latest stable 4.x: **v4.4.13** (composer outdated, packagist and GitHub releases agree). **No update available, so there is no installed-to-latest delta.**
- Constraint: `composer.json:40` `"livewire/livewire": "^4.0"`. This is a package, so consumers may still be on any 4.x release.

### What matters between 4.0 and 4.4.13 (for consumers on older versions)

Security (GitHub advisories of livewire/livewire):
- GHSA-vw9g-2c4c-g767 (2026-11-21, medium): changing the Host bypasses persistent middleware. 4.0.0 to below 4.4.9.
- GHSA-mhf7-xp6r-6qrc (2026-10-22, medium): `#[Authorize]` / `#[Json]` bypass. 4.3.0 to below 4.4.8. Not used here.
- GHSA-g3hc-697w-wm82 (2026-08-10, medium): DOM XSS in client state handling. Up to 4.3.3.
- 4.4.9, 4.4.10, 4.4.11, 4.4.12, 4.4.13 each say "includes security fixes"; the notes give no detail. They ask to refresh open pages after deploying.

**Recommendation: raise the floor to `^4.4.13`.** `^4.0` lets a host install versions with the advisories above. This is a compatibility decision for the maintainer (4.x-only, so no major break).

Fixes relevant to code this project has:
- File uploads (Chat, group photo): 4.2.3 403 when persistent middleware changes the session id; 4.3.1 silent hang on network failure; 4.4.1 `_removeUpload` for collections; 4.4.2 content-based temporary upload MIME detection; 4.4.8 MP3 MIME detection.
- Nested components, drawers, modal: 4.3.0 unchanged reactive children skip lifecycle; 4.3.1 slots on lazy components; 4.4.4 children kept mounted on island render.
- Events/listeners: 4.3.0 lazy components receiving events before mount; 4.4.2 failed responses revert rejected updates.
- Navigate (chat list to chat): 4.2.2 CSP nonce; 4.3.2 autofocus after navigate; 4.4.2 loading stays active through redirects; 4.4.5 fragment scrolling.
- `wire:loading` (used heavily): 4.4.3 restores existing attributes and classes afterwards.
- Models in public properties (`loadedMessages`, `conversation`): 4.4.3 resolved models reused across properties; 4.4.8 faster synth resolution.

Behaviour changes and deprecations:
- 4.1.0 (breaking): `wire:model.blur/.change/.enter` also delay the client-side sync; add `.live` for the old behaviour. The project already writes `wire:model.live.blur` where it uses blur, so it is unaffected.
- Deprecated but working: JS hooks `commit` and `request` (use `Livewire.interceptMessage/interceptRequest`), `$wire.$js('name', fn)` and bare `$js(...)`. **None are used here.**
- v3 to v4: `stream()` parameter order, `wire:scroll` to `wire:navigate:scroll` (already done), `wire:transition` modifiers removed (not used), component tags must be closed (they are).

## 2. Config

- **The project has no `config/livewire.php`** (`config/` holds `demo.php`, `view.php`, `wirechat.php`), so `V/config/livewire.php` applies in the demo and each host's own file applies in production. There is nothing to diff.
- Only runtime override found: (tests) `tests/TestCase.php:76` sets `livewire.temporary_file_upload.disk=public`; `tests/Feature/ChatTest.php:1134,1160` set upload `rules`.
- No `setUpdateRoute`, `setScriptRoute`, `forceAssetInjection` or `addPersistentMiddleware` calls.

Defaults that interact with the package:
- `temporary_file_upload.rules` = null, meaning `required|file|max:12288`. Panel defaults are also 12288 (`src/Panel/Concerns/HasAttachments.php:19,23`), so they match. A host that raises `mediaMaxUploadSize()`/`fileMaxUploadSize()` above 12288 is still stopped by Livewire's rule unless it changes that config too. Worth documenting.
- `temporary_file_upload.middleware` = `throttle:60,1`; panel `maxUploads` is 10.
- `payload.max_size` 1 MB, `max_calls` 50, `max_components` 200, `max_nesting_depth` 10. The chat snapshot grows with `loadedMessages`, so the size of a long chat's request should be measured (not measured here).
- `inject_assets` true; the package layout also writes `@livewireStyles`/`@livewireScripts` (`resources/views/layouts/app.blade.php`).
- `navigate.show_progress_bar` true, `#2299dd` (not the panel's primary colour; host setting).
- `csp_safe` false, `release_token` 'a', `smart_wire_keys` true, `inject_morph_markers` true, `legacy_model_binding` false, `pagination_theme` tailwind (no `links()` call here).
- `component_layout` `layouts::app`: not relied on; pages call `->layout($panel->getLayout())` (`src/Livewire/Pages/Chats.php:18`, `Chat.php:36`).

## 3. Component formats

- Class-based components
  - Supported: yes (`V/src/Component.php`, `V/src/Finder/Finder.php`).
  - Used: all components in `src/Livewire`, registered by alias in `src/WirechatServiceProvider.php:228-278`.
  - Adopt: keep. Aliases and classes are public API and hosts extend them (`tests/Feature/HostOverrideTest.php`).
- Single-file (SFC) and multi-file (MFC)
  - Supported: yes (`V/src/Compiler`, `V/src/Features/SupportSingleAndMultiFileComponents`).
  - Used: no.
  - Adopt: no. It would break subclassing and published views, and the SFC form is Volt-like, which the brief rules out.
- `Livewire::addNamespace/addLocation/addComponent`
  - Supported: yes (`V/src/LivewireManager.php`). Used: no, explicit `Livewire::component()`.
  - Adopt: no. Explicit aliases, including the legacy ones at lines 264-275, are clearer.
- `Route::livewire()`
  - Supported: yes (4.1.3 made it available to package providers).
  - Used: no. `routes/web.php` uses `Route::view('wirechat::pages.*')`, which embeds the components.
  - Adopt: no. The pages combine two components in one view.
- Slots and `$attributes` forwarding
  - Supported: yes (`V/src/Features/SupportSlots`, `SupportHtmlAttributeForwarding`).
  - Used: only `:class` on `<livewire:wirechat.chats>` (`resources/views/livewire/widgets/wire-chat.blade.php:204`); no component slots.
  - Adopt: no.

## 4. PHP attributes

All classes are in `V/src/Attributes`, implemented by `V/src/Features/*/Base*.php`.

- `#[Locked]`
  - Supported: yes (`SupportLockedProperties`).
  - Used: 73 places across `src/Livewire` (Chat.php:76-144, Members, Requests, Send, Widgets/Wirechat and others).
  - Adopt: already in use. Unlocked state that looks server-owned: `Chat::$hasPendingOutgoingMessageRequest` (`Chat.php:142`; only read to show a notice at `footer.blade.php:46`, recomputed in `syncMessageRequestState()` `Chat.php:1799-1810`, so tampering affects only the sender's own notice); `Chat::$paginate_var`, `$canLoadMore/Older/Newer`, cursor properties (`Chat.php:99-115`), `Chats` cursors, `Permissions::$group` (guarded by the `updating` hook at `Permissions.php:65`). No exploit was tested.
- `#[On]`
  - Supported: yes (`SupportEvents`), including `{property}` placeholders in names.
  - Used: 26 places (Chat.php:65,189,225; Chats.php:309-335; Modal.php:29; widget). Dynamic ones use `getListeners()` (Chat.php:154, Chats.php:94, Requests.php:61).
  - Adopt: already in use; keep `getListeners()` where panel settings decide.
- `#[Computed]` (also `persist`, `cache`)
  - Supported: yes (`SupportComputed`).
  - Used: Chat.php:1615; Chats.php:119,151; Requests.php:54,114,133,152,160,166; `HasPanel.php:89` (`cache: false`).
  - Adopt: keep. `persist`/`cache`: no, data is per user, panel-aware and must stay fresh.
- `#[Renderless]`
  - Supported: yes (`SupportRenderless`; 4.3.4 and 4.4.0 fixed batching).
  - Used: `Chat.php:832`, `Concerns/InteractsWithAttachmentDownloads.php:24`; one `skipRender()` at `Chat.php:1865`.
  - Adopt: **maybe, with care**: conditional `skipRender()` (the attribute cannot be conditional) in event handlers that return early and still re-render the component:
    - `Chat::handleMessageRequestUpdated` `Chat.php:1930-1940`: an update about another conversation re-renders the whole open chat with its message list.
    - Not a candidate: `Chats::refreshComponent` (`Chats.php:345-349`) also returns early, but its re-render updates the pending-requests badge (`chats/partials/header.blade.php:72-74`).
    - `Chat::appendNewMessage` `Chat.php:226-246` (message already loaded or own) and `removeDeletedMessage` (own message, `Chat.php:199-200`). Sends use `toOthers()` (`Chat.php:1343`), so the own-message case is mainly the user's other tabs.
    - **Caveat:** an imperative `skipRender()` suppresses the render of the whole request. The 4.4.0 batching fix covers only the attribute and `.renderless` (`V/src/Mechanisms/HandleComponents/HandleComponents.php:615-627`). If Livewire batches such an event with an action that needs a render (for example `sendMessage`), the screen goes stale. Whether that batching happens was not tested; test it before adopting.
    - `Requests::refreshFromNotify` `Requests.php:97-101`: non-request notifications re-render (safe only if every change to a request carries `is_request`; check the event).
- `#[Async]`
  - Supported: yes (`SupportAsync`; JS 12387).
  - Used: no.
  - Adopt: no. Actions here change state or authorize; docs warn against async state mutation.
- `#[Json]`
  - Supported: yes (`SupportJson`).
  - Used: no. `loadMessages()` (Chat.php:1557-1562) deliberately returns nothing.
  - Adopt: no.
- `#[Js]`
  - Supported: yes (`SupportJsEvaluation`). Used: no. Adopt: no, JS lives in Alpine.
- `#[Isolate]`
  - Supported: yes (`SupportIsolating`). Used: no.
  - Adopt: no, no measured case of one component blocking a batch.
- `#[Lazy]`
  - Supported: yes (`SupportLazyLoading`), with `bundle:`.
  - Used: no attribute. `placeholder()` exists in `Chat.php:1564`, `Chat/Info.php:55`, `Chat/Group/Info.php:260`, but no tag or `@livewire` call passes `lazy` or `defer`, so inside the package these methods never run (a host can still pass `lazy` to `<livewire:wirechat.chat>`).
  - Adopt: **maybe**, for `wirechat.chat.info` and `wirechat.chat.group.info` when opened in the drawer: the placeholder is already written, and `Group/Info` runs several queries in `mount()` and `render()`. Pass it as a drawer argument rather than the attribute, to leave host usage alone. Costs a second request; measure first.
- `#[Defer]`
  - Supported: yes (`SupportLazyLoading/BaseDefer.php`). Used: no. Adopt: no, same reasoning as above.
- `#[Url]`
  - Supported: yes (`SupportQueryString`). Used: no.
  - Adopt: no. A package should not add query parameters to host URLs; `Requests::$activeTab` lives in a drawer.
- `#[Session]`
  - Supported: yes (`SupportSession`). Used: no. Adopt: no; keys would have to be scoped by panel and guard.
- `#[Reactive]`, `#[Modelable]`
  - Supported: yes (`SupportReactiveProps`, `SupportWireModelingNestedComponents`). Used: no; parents and children talk by events.
  - Adopt: no.
- `#[Validate]`
  - Supported: yes (`SupportValidation/BaseValidate.php`).
  - Used: `New/Group.php:37-45`; commented out in `Chat/Group/Info.php:39-40`. Elsewhere inline `$this->validate([...])`.
  - Adopt: keep. Panel-dependent rules cannot go in attributes.
- `#[Rule]`
  - Supported: yes, older name of `Validate`. Used: no. Adopt: no.
- `#[Authorize]`
  - Supported: yes, since **4.3.0** (`SupportAuthorization`); secure from 4.4.8.
  - Used: no; checks are `abort_unless` with `Support\Access` and `Concerns/ReauthorizesDialog`.
  - Adopt: no. It works through Gate abilities, Access is panel and participant based, and it would force the floor to 4.4.8+.
- `#[Title]`
  - Supported: yes. Used: `Pages/Chats.php:13`, `Pages/Chat.php:32` (literal `'Chats'`).
  - Adopt: keep, but the literal is not translated; `->title(__(...))` would fix that (the layout at `layouts/app.blade.php` prints the panel heading and ignores the title anyway, so it currently has no visible effect with the package layout).
- `#[Layout]`
  - Supported: yes. Used: no; layout comes from the panel at runtime. Adopt: no.
- `#[Transition]`
  - Supported: yes (`SupportTransitions`). Used: no. Adopt: no.

## 5. wire: directives

- `wire:click` and other event listeners (`wire:{event}`; modifiers `.prevent .stop .self .once .debounce .throttle .window .document .outside .passive .capture .async .renderless .preserve-scroll`)
  - Supported: yes (JS 17206-17235, 4716-4790).
  - Used: `wire:click` widely (about 65 matches).
  - Adopt modifiers: `.async`/`.renderless` no. `.preserve-scroll` no; scroll is already handled in Alpine.
- `wire:submit`
  - Supported: yes (JS 17212 adds prevent; disables the form during the request).
  - Used: `chat/group/info.blade.php:68`, `new/group.blade.php:16`, `chat/partials/body.blade.php:603`.
  - Adopt: in use.
- `wire:model` (`.live .blur .change .enter .lazy .debounce .throttle .number .boolean .fill .deep .renderless`)
  - Supported: yes (JS 4905-5095, 17550). `.renderless` since 4.3.4.
  - Used: search inputs `.live.debounce` (`components/search-input.blade.php:9`, `new/chat.blade.php:31`), one `.live.blur`, `.live` at `chat/group/links/create.blade.php:17`, plain elsewhere.
  - Adopt: **yes, drop `.live` at `links/create.blade.php:17`**. `name` is only read when the link is saved (`Links/Create.php:84`); there is no update hook and the view only shows `@error('name')`, so each typing pause costs a request that changes nothing visible (unless a live error message is wanted). Check the create tests first.
- `wire:loading` (`.class .attr .remove .delay[.short|.long|.longest]`), `wire:target`
  - Supported: yes (JS 17311).
  - Used: about 45 loading and 19 target uses (footer, body, join requests, list).
  - Adopt: in use.
- `data-loading` attribute (Tailwind `data-loading:` variants)
  - Supported: yes (JS 16918).
  - Used: no.
  - Adopt: no. Most uses disable buttons, which CSS does not do for keyboard users.
- `wire:key`
  - Supported: yes (JS 13881, 16401; `SupportCompiledWireKeys`).
  - Used: about 35, plus `key($id)` on dynamic components.
  - Adopt: in use.
- `wire:navigate` (`.hover`, `.preserve-scroll`)
  - Supported: yes (JS 15572, 16991-16995; `SupportNavigate`).
  - Used: `chats/partials/list.blade.php:48`, `chat/partials/header.blade.php:21`; theme re-applied on `livewire:navigated` (`layouts/app.blade.php:32`).
  - Adopt `.hover` on the list rows: no; it would prefetch chats on hover, and a prefetch runs `mount()`, which may mark them read (not verified).
  - Navigate view transitions (`wire:transition.navigate`, JS 15208, backported in 4.4.5): supported, not used, adopt: no.
- `wire:navigate:scroll`
  - Supported: yes. Used: `chats/chats.blade.php:102`. Adopt: in use.
- `wire:current`
  - Supported: yes (JS 17029; `SupportWireCurrent`).
  - Used: no; selection is Alpine `selectedConversationId` (`chats/chats.blade.php:4,36`).
  - Adopt: no. The widget has no URL to match.
- `wire:confirm` (`.prompt`)
  - Supported: yes (JS 17266).
  - Used: info, group info, join requests, link show, members, banned, header, body views.
  - Adopt: in use. It relies on the native dialog.
- `wire:ignore` (`.self`, `.children`)
  - Supported: yes (JS 17530).
  - Used: `components/video.blade.php:14`, `join/lobby.blade.php:23`, `chat/partials/footer.blade.php:60`, `chats/partials/header.blade.php:11`.
  - Adopt: in use.
- `wire:poll` (`.keep-alive .visible`, minutes since 4.4.3)
  - Supported: yes (JS 17708). Used: no, Echo is used. Adopt: no.
- `wire:init`
  - Supported: yes (JS 17701). Used: no. Adopt: no.
- `wire:intersect` (`:leave .once .dwell .half .full .threshold .margin .parent`)
  - Supported: yes (JS 17076; `SupportWireIntersect`); dwell timing 4.4.3.
  - Used: no. The list uses a `@scroll.self.debounce` handler (`chats/chats.blade.php:87-99`); older messages use custom scroll JS in `chat/partials/body.blade.php`.
  - Adopt: **optional yes for the chat list only**: `wire:intersect="loadMore"` on a sentinel under the list would replace the handler, whose test `scrollTop + clientHeight >= scrollHeight - 1` can miss with fractional zoom (not reproduced). Keep the message history code, it preserves scroll position on prepend. Since 4.0.
- `wire:sort` (`:item :group :group-id :handle :ignore`)
  - Supported: yes (JS 17101-17150, 8495). Used: no. Adopt: no, nothing is user-ordered.
- `wire:transition`
  - Supported: yes, View Transitions based (JS 15080-15208). Used: no; Alpine `x-transition` is used. Adopt: no.
- `wire:show`, `wire:text`, `wire:bind:*`
  - Supported: yes (JS 17820, 17837, 17854). Used: no. Adopt: no.
- `wire:ref`
  - Supported: yes (JS 13137; `SupportWireRef`). Used: no; `x-ref` covers it. Adopt: no.
- `wire:dirty`
  - Supported: yes (JS 13349). Used: no. Adopt: no; a possible unsaved-state hint in group forms is a new feature.
- `wire:offline`
  - Supported: yes (JS 17299). Used: no.
  - Adopt: no for modernisation. An offline banner in the chat footer would be a useful product addition, with translation.
- `wire:cloak`
  - Supported: yes (JS 17543). Used: no, `x-cloak` is. Adopt: no.
- `wire:replace`
  - Supported: yes (JS 17521). Used: no. Adopt: no.
- `wire:stream` (`.replace`)
  - Supported: yes (JS 16810-16815). Used: no. See streaming.

## 6. Blade directives and tags

- `<livewire:... />`, `@livewire`
  - Supported: yes (`V/src/Mechanisms/CompileLivewireTags`, `RenderComponent.php:11`).
  - Used: pages, chat, chats, widget; dynamic `@livewire` in both drawers, modal and widget; `WirechatServiceProvider.php:533`.
- `@script`, `@assets`
  - Supported: yes (`SupportScriptsAndAssets.php:72-105`).
  - Used: `@assets` `chat/chat.blade.php:7`; `@script` `chat.blade.php:186`, `drawer.blade.php:3`, `chats/drawer.blade.php:2`, `footer.blade.php:560`, `widgets/wire-chat.blade.php:4`. `modals/modal.blade.php:3` has a plain `<script>`.
  - Adopt: in use.
- Bare `<script>` in component views
  - Supported: only for SFC/MFC. Not applicable.
- `@teleport`
  - Supported: yes (`SupportTeleporting.php:12`). Used: `footer.blade.php:58`. Adopt: in use.
- `@persist` / `$persist` element
  - Supported: yes (`SupportNavigate.php:13`).
  - Used: no.
  - Adopt: **not now**. Persisting the chat list across `wire:navigate` would avoid rebuilding it on each chat switch (it resets its loaded pages in `Chats::mount()`, `Chats.php` mount), but the list is panel-specific and would need keying per panel and user, and selection updates. Prototype and measure first.
- `@entangle`
  - Supported: yes (`SupportEntangle.php:12`). Used: not the directive; `$wire.entangle('body')` at `footer.blade.php:274`.
  - Adopt: keep.
- `@this`
  - Supported: yes (`ExtendBlade.php:40`). Used: no.
- `@island`/`@endisland`, `@placeholder`
  - See islands and lazy. `@placeholder` is SFC/MFC only (`V/src/Compiler/Parser/Parser.php:23`).
- `@livewireStyles`, `@livewireScripts`, `@livewireScriptConfig`
  - Supported: yes (`FrontendAssets.php:33-35`). Used: the first two in the layouts. The package's `@wirechatAssets`/`@wirechatStyles` are its own.

## 7. Islands

- Supported: yes (`V/src/Features/SupportIslands`; `name`, `lazy`, `defer`, `always`, `skip`, `wire:island(.append|.prepend)`, `$wire.$island()` since 4.1.1). Many fixes up to 4.4.8.
- Used: no.
- Adopt: **not for now**.
  - Message list: the cost is mostly `loadedMessages` in the snapshot and its rehydration (`Chat.php:94,1270-1279`), which islands do not shrink. Typing does not request (`body` is entangled and deferred).
  - Chat list `loadMore` with append: `conversations()` queries all loaded ids on each call (`Chats.php:151-215`), so it would need a redesign to render only the new page.
  - Candidate if measured to matter: the header or join-request counts, which change independently of the messages.

## 8. Lazy, defer, bundle

- Supported: yes (`lazy`, `defer`, `.bundle`, island `lazy/defer`; `SupportLazyLoading.php`).
- Used: none (only `loading="lazy"` on an image).
- Adopt: see `#[Lazy]` (drawer info panels, maybe).

## 9. Async and parallel requests

- Supported: yes (`.async`, `#[Async]`; `.live` updates run in parallel and polls do not block).
- Used: none explicitly.
- Adopt: no.

## 10. JavaScript side

- `$wire` methods and magics (`$get $set $call $toggle $watch $effect $refresh $commit $dispatch* $on $hook $parent $el $id $refs $errors $dirty $island $js $entangle $upload*`)
  - Supported: yes (JS 13700-13840).
  - Used: `$wire.x()` calls throughout, `$wire.get/set`, `entangle`, `dispatch`, `upload`/`removeUpload` (`footer.blade.php:601,626`), `$dispatch`/`$set` in `wire:click`.
  - Adopt `$errors`: optional; `footer.blade.php` and `Chat.php:494-520` turn validation errors into toasts, which works.
- JS actions (`$wire.$js.name`)
  - Supported: yes. Used: no. Adopt: no, Alpine methods serve.
- Interceptors (`Livewire.interceptAction/Message/Request`, `$wire.$intercept`)
  - Supported: yes (JS 12559-12580).
  - Used: no, and no deprecated `Livewire.hook`.
  - Adopt: no concrete need found. Note that 4.4.2 reverts rejected updates on failed responses.
- Server-side `$this->js()`
  - Supported: yes. Used: `Chat.php:1736` to run `Livewire.dispatch('openWirechatModal', ...)`, with a comment explaining why.
  - Adopt change: **maybe**. `$this->dispatch('openWirechatModal', ...)` reaches the same `#[On]` listener (`Modal.php:29`) without evaluating a string (needed for CSP). Read the comment at `Chat.php:1721-1730` before changing.
- `Livewire.on/dispatch/dispatchTo` and Alpine `$dispatch`
  - Used: drawers, modal, close buttons. Matches the AGENTS.md rule.
- Echo listeners (`echo-private:`)
  - Supported: yes. Used: Chat, Chats, Requests. Adopt: in use.
- Alpine (bundled with plugins: intersect, collapse, focus, anchor, sort, mask, resize)
  - Used: `x-intersect` (`components/video.blade.php:17`), `Alpine.data` (`footer.blade.php:562`), `Alpine.store` (`header.blade.php:181`).
- Component JS/CSS modules
  - Supported: SFC/MFC (`SupportJsModules`, `SupportCssModules`). Not applicable.

## 11. Streaming

- Supported: yes. Signature `stream($content, $replace, $name, $el, $ref, $to)` (`V/src/Features/SupportStreaming/HandlesStreaming.php:9`). Docs: not compatible with Octane. The docs page still shows `to:`, which the installed signature also accepts.
- Used: no `->stream()` (file downloads use Laravel's `StreamedResponse`, which is unrelated).
- Adopt: no.

## 12. Synthesizers

- Built in: scalars, `Array`, `Collection`, `StdClass`, `Enum`, `Carbon`, `Stringable` (`V/src/Mechanisms/HandleComponents/Synthesizers`), `Model`, `EloquentCollection` (`SupportModels`), `Wireable`, `FileUpload`, `FormObject`, legacy model synths.
- Used implicitly: models (`conversation`, `authParticipant`), Eloquent collections (`loadedMessages`), enums, uploads.
- Custom synths / `Wireable`: none. Adopt: no. `Panel|string` is kept as an id string (`HasPanel.php`).
- Point to watch: `loadedMessages` as collections of models means one rehydration per request; keeping ids only, as `Chats::$conversationIds` does, is the known alternative. It is a larger, API-visible change (subclasses see the property).

## 13. Other features

- Form objects (`Livewire\Form`)
  - Supported: yes. Used: no. Adopt: no; forms have one to three fields and moving them renames public properties hosts may rely on.
- File uploads (`WithFileUploads`)
  - Used: `Chat`, `New/Group`, `Group/Info`, `Permissions`, `Members`, `AddMembers`. No upload input was found for `Permissions` or `Members` (`AddMembers` view not checked), so the trait there may be unused; removing it changes subclass behaviour.
- Pagination (`WithPagination`)
  - Used: `Chat.php:73`, `Members.php:32`. `Members.php:210` and `PastMembers.php:138` pass `page` by hand; no `paginate()` call was found in `Chat`, so the trait there looks unused.
- Lifecycle and trait hooks
  - Used: `mount`, `updating`, `updated*`, `hydrateLoadedMessages`, `mountHasPanel`/`hydrateHasPanel`, `hydrateReauthorizesDialog`. In line with docs.
- Persistent middleware
  - Supported: yes (`V/src/Mechanisms/PersistentMiddleware`; default list at lines 20-29 holds auth and binding middleware).
  - Used: none added. `routes/web.php:49-65` applies panel `getMiddleware()` and `getChatMiddleware()` to page routes; custom host middleware there is **not** re-run on Livewire update requests. `HasPanel::hydrateHasPanel` does re-check `canAccessWirechatPanel`.
  - Adopt: **worth a decision**. A host that puts, say, a subscription or verified check in `middleware()` would expect it on actions too; either register panel middleware as persistent or document that it is page-only. Not tested.
- Release tokens
  - Supported: yes (`V/src/Features/SupportReleaseTokens/ReleaseToken.php:30-31`; per component `releaseToken()`).
  - Used: no.
  - Adopt: optional. A static `releaseToken()` with the package version would force open pages to reload after a wirechat upgrade changes component state.
- CSP-safe build
  - Supported: yes (`csp_safe`, `V/dist/livewire.csp*.js`).
  - Used: no (false).
  - Adopt: no in the package. Note that hosts turning it on will likely break wirechat: large inline Alpine objects, `onclick=` (`components/actions/close-modal.blade.php:2`, `copy.blade.php:9`), inline scripts in the layout and `renderAssets()`, and `$this->js()`. Not tested. Document as unsupported or plan separate work.
- Redirects, downloads, events, teleport, morph markers, locales, Octane support: handled by the framework; `$this->redirect` at `Concerns/Widget.php:56,70`.
- Testing
  - Used: `Livewire::test` in (tests), `christophrumpel/missing-livewire-assertions`. Browser testing was not looked at.

Folders in `V/src/Features` with no entry of their own are treated as framework internals or are covered above: `SupportAccessingParent`, `SupportAttributes`, `SupportAutoInjectedAssets`, `SupportBladeAttributes`, `SupportChecksumErrorDebugging`, `SupportConsoleCommands`, `SupportDataBinding`, `SupportDataLoading`, `SupportDisablingBackButtonCache`, `SupportDisablingFormsDuringRequest`, `SupportErrorResponses`, `SupportFileDownloads`, `SupportInterceptors`, `SupportJsComponent`, `SupportLargePayloads`, `SupportLegacyModels`, `SupportLocales`, `SupportMagicActions`, `SupportMagicErrors`, `SupportModels`, `SupportMorphAwareBladeCompilation`, `SupportMultipleRootElementDetection`, `SupportNestedComponentListeners`, `SupportNestingComponents`, `SupportPageComponents`, `SupportPreserveScroll`, `SupportRedirects`, `SupportRequestInteractions`, `SupportStdClasses`, `SupportTesting`, `SupportWithMethod`, `SupportOctane`.

## 14. Suggested order (all small)

1. Raise `composer.json` to `^4.4.13` (security). **Done** `3af9183`.
2. Drop `.live` on the invite link name input.
3. Test batching, then consider `skipRender()` in the early-return event handlers.
4. Decide and document persistent middleware, CSP and the upload size ceiling.
5. Measure before touching: lazy drawer info panels, islands, `loadedMessages` snapshot size, `@persist` for the list.
6. Optional: `wire:intersect` for the chat list, release token.
