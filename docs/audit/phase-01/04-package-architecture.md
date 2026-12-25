# 04 — Package architecture

Baseline `b7e36f471ae90a238f90cfc2d9514b4a860e9d72`. Diagrams: `diagrams/architecture.md`. Status per row/section; default **STATIC_ANALYSIS_ONLY**.

## Entry points

Auto-discovered `Wirechat\Wirechat\WirechatServiceProvider` (`composer.json` `extra.laravel.providers`), `src/Support/helpers.php` (autoload `files`), and host `PanelProvider` classes.

### register() — `src/WirechatServiceProvider.php:202-226`

Merges `config/wirechat.php`; binds singletons `'wirechat'` (`WirechatService`), `ColorService`, `WirechatEncryption`, `WirechatSettingsManager`, `PanelRegistry`; binds `LiveUpdates` as **scoped**. No I/O. Panels register in the `register()` of each host provider, so they exist before any `boot()`.

### boot() — `:77-164`, in order

| Step | Lines | HTTP | Livewire update | artisan | queue worker |
|---|---|---|---|---|---|
| default palettes (`bootColors`) | 82, 187-199 | x | x | x | once |
| register 4 commands | 85-92 | | | x | (console) |
| 3 policies, host policies win | 97, 170-185 | x | x | x | once |
| 40 Livewire aliases (28 names + 12 legacy) | 98, 229-283 | x | x | x | once |
| rate limiter `wirechat-invite` | 99, 285-299 | x | x | x | once |
| `routes/web.php` (skipped when routes cached) | 101 | x | x | x | once |
| view namespace, 57 anonymous components (directory scan), 17 view composers | 102-104, 315-362 | x | x | x | once |
| publish tags | 107-142 | | | x | (console) |
| `require routes/channels.php` (always, also when routes are cached) | 151 | x | x | x | once |
| `@wirechatAssets`, `@wirechatStyles` | 154-157 | x | x | x | once |
| middleware aliases + Livewire persistent middleware | 160, 301-310 | x | x | x | once |
| translations | 163 | x | x | x | once |

Work per request type:

- **Full page**: boot, then `web` → panel middleware → `wirechat.setPanel` → `wirechat.panelAccess` → `PersistPanelMiddleware` (+ `belongsToConversation` on the chat route) (`routes/web.php:59-85`).
- **Livewire update**: boot; `PersistPanelMiddleware` re-runs the panel's middleware minus throttle/signature/membership (`src/Middleware/PersistPanelMiddleware.php`); each component's `hydrateHasPanel()` sets the panel and re-checks access.
- **Queue job / broadcast**: no route middleware; panel comes from the serialized id (`Traits/InteractsWithPanel.php`), else default.
- `File::allFiles()` + 57 `Blade::component()` calls run on every boot (`:347-362`). MEASURED (noisy, load average 45-67, one machine): `allFiles` mean 15 ms over 200 calls. Not representative of an idle server; re-measure in phase 34. The loop is not removable as is: the `Blade::component` aliases resolve through the view namespace and therefore honour published overrides, `anonymousComponentPath` points only at the package.

**Unregistered command (VERIFIED, `php artisan list` on the demo application):** `wirechat:delete-expired` (`src/Console/Commands/DeleteExpiredMessage.php`) is missing from the `commands()` list at `:86-91`. `DeleteExpiredMessagesJob` is dispatched only by that command, and no query hides expired messages, so disappearing messages (`Conversation::turnOnDisappearing()`) are neither deleted nor hidden unless the host dispatches the job itself. WC-ARCH-013.

## Caching

On a disposable copy of the demo application `config:cache`, `route:cache`, `view:cache`, `event:cache` each succeeded (**VERIFIED_WITH_LIMITATIONS**: command success only; no request served from the cached app, no fresh consumer install).

- Route cache: panel routes (and closures behind `registerRoutes()`/`mountUrl()`) are frozen at cache time. Channels are deliberately `require`d, not `loadRoutesFrom`ed, so they survive route caching (`:144-151`).
- View cache: directives compile only to a static call and resolve panel/user/locale at render time (`:364-399`).
- Config: the shipped file holds scalars and class strings; `env()` is used only there.
- With no panel registered, `web.php` and `channels.php` each log a warning on every boot (`routes/web.php:29-33`, `channels.php:27-31`).

## Long-running workers (Octane / queue) — runtime under Octane NOT_TESTED

| State | Behaviour | Assessment |
|---|---|---|
| `PanelRegistry::$currentPanel` | set by requests/components, never reset | next request without panel middleware (e.g. host page calling `@wirechatStyles`) sees the previous panel. WC-ARCH-007 |
| `ColorService::$colors` | panel palettes merged in on every `setCurrent()` | cross-panel bleed for `wirechatColor()`; reproduced in one process (probe E4) |
| `WirechatService::$tableNames` | cached for process life (`WirechatService.php:30-64`) | fine unless table config changes per tenant; `resetTableNameCache()` exists |
| `PanelRegistry::get(ProviderClass)` | may register a panel lazily (`:106-126`), without routes | side effect of a read |
| service worker path | `asset()` evaluated at registration | host/URL of boot time |
| `LiveUpdates` | scoped | correct |

No `static` properties in `src` (grep).

## Package boundary

- `src/` refers to the host app only as the default user class `App\Models\User` (`config/wirechat.php`, `HasUsersSearch.php:66-80`) and in the generator namespace of `make:wirechat-panel`. **VERIFIED** by grep.
- `App\` and demo `Database\` namespaces are `autoload-dev`; `.gitattributes` export-ignores the demo app; `PackageBoundaryTest` checks publish tags (not run by this agent).
- `git archive` of the baseline still ships `TASKS.md`, `GATES.md`, `AGENTS.md`, `docs/` (14 files), `phpunit.xml`, `phpstan.neon`, `composer.lock`, the 535 KB preview PNG, `database/factories/AttachmentFactory.php`, `database/seeders/ParticipantSeeder.php` and two `.DS_Store`. **VERIFIED**. WC-ARCH-011.

## Override points

| What | Mechanism | Bypasses / limits |
|---|---|---|
| 11 models | `wirechat.models.*`, validated subclass (`WirechatService.php:302-537`) | no hard-coded `Model::query/new` for package models found outside the service (grep). Events/jobs are not replaceable |
| user model | `wirechat.models.user`, contract + trait | the trait adds a public `?string $panel` property to the host model (`InteractsWithWirechat.php:46`, `InteractsWithPanel.php:13`). WC-ARCH-002 |
| 3 policies | `wirechat.policies.*`; an app policy on the base model wins | `Access::inspect()` falls back to the package policy when a host policy lacks an ability |
| guards | `Panel::guards()` — used by channels and attachment requests only | pages and components use `auth()`/default guard; `auth` middleware forced. WC-ARCH-001 |
| table names | `wirechat.table_prefix`, all 11 models set `$this->table` from it | prefix + table are overwritten in each constructor, so a subclass must set `$table` after `parent::__construct()` |
| connection | only via an overridden model's `$connection` | `WriteTransaction` and most writers follow the model connection; `Conversation.php:113`, `Message.php:210`, `Participant.php:132` use `DB::transaction` (default connection). Migrations use the default connection. WC-ARCH-003 |
| views / translations | publish to `vendor/wirechat` | published views freeze markup (README notes CDN leftovers) |
| Livewire components | host may re-register an alias after the package | undocumented, **NOT_TESTED** |
| search, conversation query | `searchUsersUsing()`, `searchableAttributes()`, `modifyConversationsQuery()` | — |

## Layering (fact)

There is no `Actions/` namespace; business logic sits in models, `InteractsWithWirechat` and Livewire components (e.g. message persistence in `Chat::persistSend`). Domain classes reach request state: `auth()` in `Conversation`, `Message`, `WithoutRemovedMessages`; current panel in `Conversation`, `Message`, `Attachment`. See 06.

## Strengths

- One provider, explicit and readable; `LiveUpdates` scoped; host policies respected.
- Validated model/policy overrides resolved through one service.
- Cache-safe directives; channel registration survives route caching, with the reason documented in code.
- `Access` centralises authorization and checks membership outside the Gate.

## Recommendations

1. Phase 03: reset current panel per request (listen to Octane/queue lifecycle or make it scoped state), keep the registry singleton.
2. Phase 03/22: separate the panel property of the trait from the host model (keep method names).
3. Phase 03/18: use the model's connection in the three delete hooks.
4. Phase 04/36: extend `.gitattributes`, untrack `.DS_Store`, add an archive-content test.
