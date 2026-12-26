# AGENTS.md

This file is the project playbook for AI coding agents working in `wirechat`.

Read this before making changes. If the user gives direct instructions that conflict with this file, follow the user.

Never create new Git branches or worktrees. Use the current branch and worktree for all changes, tests, reviews and delegated work. This also applies to tools and skills that create branches or worktrees automatically.

## What This Package Is

`wirechat` is the base Laravel + Livewire chat package for:

- private chats
- self chats
- group conversations
- embeddable widget chat
- attachments and media sharing
- replies, deletes, and group member management
- panel-based configuration and theming

This file should read as `wirechat`-first guidance, not as a trimmed copy of pro-only conventions.

Think of this package as the core product surface:

- it should feel complete and coherent on its own
- it should stay friendly to projects using only the base package
- it may share concepts or extension seams with pro, but pro is not the default assumption here

Core expectations:

- it is panel-driven
- it supports polymorphic participants
- it supports multiple guards and participant model types
- it supports full-page and widget chat experiences
- it exposes package APIs through panels, traits, contracts, routes, and model overrides

Changes should preserve package compatibility and keep extension points stable.

## Relationship To Pro

`wirechat-pro` may build on some of the same ideas, naming patterns, or extension surfaces, but this repo should not be shaped around pro-first assumptions.

When working here:

- design and document features so they make sense in the base package on their own
- avoid language that makes the base package sound incomplete or secondary
- acknowledge shared concepts with pro when it helps future compatibility
- do not introduce abstractions that only make sense because of pro unless the user explicitly asks for that direction
- prefer neutral wording like "shared", "compatible", or "future-friendly" over "pro-only" framing

## Core Stack

Main runtime dependencies from `composer.json`:

- PHP `^8.6`
- Laravel `^13`
- Livewire `^4.4.13` (older 4.x releases have security advisories)
- Laravel Prompts

Main dev/test tooling:

- Orchestra Testbench
- Pest
- Laravel Pint
- Larastan / PHPStan

Only PHP 8.6+, Laravel 13 and Livewire 4 are supported. Do not add branches or workarounds for older versions.

## Architecture Rules

- Actions / Services (and the models and traits of this package) hold business logic.
- Livewire components hold server state and authorization.
- Alpine holds local UI state only; never trust it for permissions.
- Blade components hold reusable markup, under `wirechat::`.
- Tailwind is the design system; `app.scss` stays valid plain CSS.
- Vite builds the assets; nothing loads from a CDN.
- No `@php` in `resources/views` or `app/views`: prepare data in `render()`, a view composer (`app/View/Composers`, for partials) or a support class. A public property overrides view data of the same name.
- Blade directives must not resolve request data while compiling.
- Events that `Livewire.on()` listens for must be sent with `Livewire.dispatch()` (or `$wire`), not Alpine's `$dispatch()`.

See `docs/DESIGN_SYSTEM.md` and `docs/COMPONENTS.md`.

## Frontend Architecture

### Blade, JavaScript and CSS Separation

#### Templates and modules

- Keep Blade templates focused on presentation markup and concise declarative bindings. Keep all user-facing strings translatable.
- Do not add executable inline `<script>` blocks or static inline `<style>` blocks to Livewire Blade templates. Do not create JavaScript-only Blade partials.
- Keep large multiline Alpine component definitions out of `x-data` and large procedural handlers out of event attributes such as `x-on:click`.
- Put reusable JavaScript behavior in standalone modules. Define package Alpine factories in dedicated TypeScript modules under `resources/js/wirechat/` and register them through `register()` in `resources/js/wirechat.ts`.
- Keep Blade directives and PHP expressions out of JavaScript and TypeScript source files. Pass runtime configuration through safely serialized `data-*` attributes, supported Alpine factory arguments or established component data.
- Keep application-specific frontend behavior outside the reusable package runtime.

#### Styles

- Follow the [Tailwind and plain CSS rules](#architecture-rules). Put static package styles in `resources/css/app.scss` or dedicated CSS modules it imports.
- Prefer existing CSS custom properties for configurable runtime themes. Use inline styles only when a value must vary at runtime.

#### Component lifecycle

- Never initialize Alpine, Livewire or Echo more than once. Keep mutable component state isolated per instance.
- Use global JavaScript listeners only when necessary. On teardown, remove owned listeners, clear timers, disconnect observers and release subscriptions.
- Preserve correct behavior after `wire:navigate`, component replacement, dynamic modal creation and widget destruction.

#### Build and distribution

- Keep the [existing CDN-free Vite build](#architecture-rules) and package asset distribution process. Ship all required runtime assets with the package.
- Keep build scripts and configuration available in a clean development checkout. Never rely on required build dependencies that exist only in ignored local directories.
- After changing JavaScript, TypeScript, CSS or asset configuration, verify the production build with `npm run build`. Review the generated package assets in `dist/` whenever source modules change.
- Before completing frontend changes, run the Blade inline-asset regression check with `npm run check:views`. The production build also runs this check.

### Realtime Architecture

#### Access and event contracts

- Treat broadcast payloads as untrusted change notifications. Revalidate current resource access on the server before reading or mutating protected state.
- Preserve isolation by current panel, authentication guard and participant morph identity (type and ID).
- Preserve public event names and payload contracts. Dispatch events that depend on committed state only after the relevant database transaction commits successfully.
- Never log private message contents, authentication credentials, sensitive notification payloads or complete production snapshots.

#### Delivery and recovery

- Handle duplicate and out-of-order events safely. Make event application idempotent where appropriate.
- WebSockets do not guarantee durable replay. Reconcile missed changes against authoritative server state.
- Bound the state used for event coalescing and deduplication. Throttling must never silently discard legitimate changes.

#### Shared subscriptions

- When a component is destroyed, remove only its own listeners. Leave a shared Echo channel only after its last consumer releases it.
- Do not register duplicate reconnect handlers.
- Keep [broadcasting and notifications](#broadcasting-and-notifications) optional. Installations without realtime features must not require Reverb or Redis.

## Main Package Concepts

### 1. Panels are a core extension surface

Panels are one of the most important concepts in Wirechat.

- Panels are registered through `PanelProvider` classes.
- Each panel must have an `id()`.
- Panels can be resolved by id or provider class.
- One panel can be marked as `->default()`.
- Panel state is tracked through `PanelRegistry`.

Key files:

- `app/Panel.php`
- `app/PanelProvider.php`
- `app/PanelRegistry.php`
- `app/Services/WirechatService.php`
- `app/Providers/Wirechat/TestPanelProvider.php`

If a change affects routes, middleware, search, theming, auth, uploads, group behavior, or widget behavior, check whether it should be panel-aware.

### 2. Panel configuration is public API

Do not casually break panel methods or their meaning.

Important panel options currently include:

- `id()`
- `path()`
- `default()`
- `layout()`
- `middleware()`
- `chatMiddleware()`
- `guards()`
- `groups()`
- `groupInvitations()`
- `invitePageLayout()`
- `maxGroupMembers()`
- `attachments()`
- `mediaAttachments()`
- `fileAttachments()`
- `maxUploads()`
- `mediaMimes()`
- `mediaMaxUploadSize()`
- `fileMimes()`
- `fileMaxUploadSize()`
- `chatsSearch()`
- `searchableAttributes()`
- `searchUsersUsing()`
- `createChatAction()`
- `createGroupAction()`
- `clearChatAction()`
- `deleteChatAction()`
- `deleteMessageActions()`
- `emojiPicker()`
- `webPushNotifications()`
- `serviceWorkerPath()`
- `broadcasting()`
- `messagesQueue()`
- `eventsQueue()`
- `colors()`
- `favicon()`
- `heading()`
- `heart()`
- `redirectToHomeAction()`
- `homeUrl()`

When changing panel behavior:

- treat it as package API
- consider existing panel providers in user apps
- prefer additive changes over breaking renames or semantic changes

### 3. Multi-auth and multi-model support are fundamental

Wirechat is built around polymorphic participants, not a single hard-coded user model.

- Participants use `participantable_id` + `participantable_type`.
- Multiple authenticatable model types can participate in conversations.
- Panels can authenticate through multiple guards via `guards([...])`.
- Access is also controlled per user model via `canAccessWirechatPanel(Panel $panel)`.

Important public surfaces:

- `app/Contracts/WirechatUser.php`
- `app/Traits/InteractsWithWirechat.php`
- `app/Models/Participant.php`
- `app/Models/Conversation.php`

The expected user-model integration is:

- implement `WirechatUser`
- use `InteractsWithWirechat`

The old `Chatable` trait still exists for backward compatibility, but `InteractsWithWirechat` is the preferred path.

Avoid changes that assume:

- only one auth guard
- only one user model
- only `App\Models\User`

### 4. Group flows are first-class package behavior

Groups are not a side feature. They include:

- ownership and admin roles
- permissions
- adding members
- invite links
- invite landing and join flow
- join requests
- past members and blocked members

Important files include:

- `app/Models/Group.php`
- `app/Models/Invite.php`
- `app/Models/JoinRequest.php`
- `app/Livewire/Chat/Group/*`
- `resources/views/livewire/chat/group/*`
- `tests/Feature/Chat/Group/*`
- `tests/Feature/Info/*`

When changing group behavior, think about:

- owner vs admin vs participant permissions
- self-exited vs admin-removed vs blocked member behavior
- public vs private group access
- panel-aware invite URLs and access
- join-request review flow and counts

Keep the base package implementation solid and self-contained. If a group feature may later be extended in pro, that is fine, but the base package should still feel intentional and complete without needing pro context.

### 5. UI modes are separate UX paths

There are two important presentation modes:

- full-page chat pages
- embeddable widget mode

Treat them as separate UX paths. A fix in one does not guarantee the other is correct.

Important files:

- `app/Livewire/Pages/*`
- `app/Livewire/Widgets/Wirechat.php`
- `resources/views/livewire/widgets/*`
- `resources/views/livewire/chat/*`

When changing drawers, modals, shell layout, or Alpine event flows, verify both modes.

## Configuration Surface

Global config in `config/wirechat.php` currently includes:

- `uses_uuid_for_conversations`
- `table_prefix`
- `models.*` overrides
- `storage.disk`
- `storage.visibility`
- `storage.directories.attachments`

Treat these as compatibility-sensitive.

In particular:

- model overrides are part of package extensibility
- table prefix and UUID settings affect migrations and schema expectations
- storage settings affect attachment persistence and URL generation

## Public Integration Points

These are high-value extension points and should be changed carefully:

### User model integration

- `WirechatUser` contract
- `InteractsWithWirechat` trait
- accessors like `wirechat_name`, `wirechat_avatar_url`, `display_name`, `cover_url`
- methods like `canCreateChats()`, `canCreateGroups()`, `canAccessWirechatPanel()`

### Panel providers

Users configure behavior through panel providers. Example providers live in:

- `app/Providers/Wirechat/TestPanelProvider.php`
- `app/Providers/Wirechat/AdminPanelProvider.php`

Panel APIs should be easy for base-package users to reason about. Do not frame configuration as if advanced or pro-style setups are the default.

### Model overrides

Users can override:

- action model
- attachment model
- conversation model
- group model
- invite model
- join request model
- message model
- participant model

Do not assume the concrete classes are always the defaults. Prefer resolving models through the `Wirechat` facade/service where possible.

## Routes, Middleware, and Access

Wirechat registers routes and middleware aliases through `WirechatServiceProvider`.

Important middleware:

- `belongsToConversation`
- `wirechat.setPanel`
- `wirechat.panelAccess`

Panel access is not just route auth:

- route middleware may allow a request
- the user model may still deny access through `canAccessWirechatPanel()`

Changes in this area should consider both route-level and model-level access checks.

## Registered Livewire Components Worth Knowing

Important components include:

- `wirechat`
- `wirechat.chats`
- `wirechat.chat`
- `wirechat.chat.drawer`
- `wirechat.chat.info`
- `wirechat.chat.group.*`
- `wirechat.modal`

If a change affects component names, arguments, or registration, treat that as public integration surface.

## Search Behavior

Search is panel-driven.

- chat list search uses panel searchable attributes
- user search for new chats/groups can be customized through `searchUsersUsing()`
- invite-link send flows also rely on panel user search

Do not hardcode search or filtering behavior if the panel already provides a callback for that concern.

## Broadcasting and Notifications

Wirechat includes:

- Echo/broadcast-based real-time updates
- panel-specific queue configuration
- optional web push notification support

Important files:

- `app/Panel/Concerns/HasBroadcasting.php`
- `app/Panel/Concerns/HasWebPushNotifications.php`
- `app/WirechatServiceProvider.php`
- `app/Jobs/*`
- `app/Events/*`

When changing broadcast or notification flows, remember that panels namespace channels and behavior.

## UI Styling Conventions

Use Tailwind zinc utilities for neutral UI by default. Avoid `--wc-light-*` / `--wc-dark-*` border and surface vars in Blade utility classes unless explicitly needed for runtime theming.

Prefer:

- `border-zinc-200 dark:border-zinc-700`
- `bg-zinc-50 dark:bg-zinc-800`
- `text-zinc-500 dark:text-zinc-400`

Reserve `primary-*` utilities for accents, actions, and highlights.

## Testing Notes

Use these commands from the repo root:

```bash
php vendor/bin/pest
php vendor/bin/pest tests/Feature/WireChatTest.php
php vendor/bin/pest tests/Feature/ChatTest.php
php vendor/bin/pest tests/Feature/Chat/Group/InviteFeatureTest.php
php vendor/bin/pint --test
php vendor/bin/phpstan analyse
composer test
```

Testing environment notes:

- tests use Orchestra Testbench
- the repository root is also an application around the package (`app/`, `bootstrap/`, `routes/app.php`, `routes/auth.php`, `app/views/`); tests run on Testbench and never boot it
- `routes/web.php`, `routes/channels.php`, `resources/views`, `resources/css/app.scss`, `config/wirechat.php`, `database/migrations` and `dist/` are shipped by the package: keep application files out of them (`tests/Feature/PackageBoundaryTest.php`)
- `App\` and the application's `Database\` namespaces stay in `autoload-dev`; add new application paths to `.gitattributes` and exclude application PHP from the package class map in `composer.json`
- `app/Console/Commands` contains package commands registered by `WirechatServiceProvider`. The local application skips automatic discovery there. Register local commands explicitly in `bootstrap/app.php` or define them in `routes/console.php`.
- package test setup is in `tests/TestCase.php`
- Vite is disabled in tests with `$this->withoutVite()`
- SQLite in-memory is the default test database

When changing behavior, prefer adding a focused regression test near the affected feature.

## Repo Map

High-value directories:

- `app/Livewire` - components and UI state
- `app/Livewire/Chat` - chat, drawers, group flows
- `app/Livewire/Widgets` - widget shell
- `app/Models` - data model behavior
- `app/Traits` - public integration helpers for user models
- `app/Panel` - panel options and public configuration surface
- `resources/views/livewire` - Blade UI structure
- `routes` - package routes and channels
- `tests/Feature` - user-facing behavior
- `tests/Unit` - model/service/trait behavior
- `app/` - package classes under `Wirechat\Wirechat\` and local application classes under `App\`
- `app/Providers/Wirechat/` - `TestPanelProvider` configures the tests and `ChatPanelProvider` extends it for the application
- `app/views/` - application auth templates and the chat settings override
- `lang/` - shared locale directories. The application owns `*/auth.php` and the JSON catalogs. Only the package groups are published by `wirechat-translations`.
- `database/app-migrations/`, `database/package-factories/` - the application's tables, the factories of the package models
- `scripts/` - asset build and checks of the running application

## Working Style For This Repo

- Favor small, targeted changes unless the user asks for broader refactors.
- Preserve package compatibility and extension points.
- Treat panel methods, routes, component aliases, and user-model integration as durable public surfaces.
- Prefer framework- and package-level abstraction points over hardcoded assumptions.
- Use panel/config/model resolution helpers instead of assuming defaults.
- When writing docs, labels, or internal guidance, make the base package feel like the primary product while still leaving room for shared patterns with pro.

## Good Final Checks

Before wrapping up, try to cover:

1. Does this change respect panel configuration?
2. Does it still work with multiple guards or participant model types?
3. Does it preserve package extension points and model overrides?
4. If the change touched groups, invites, or join requests, is there focused test coverage for the updated behavior?
