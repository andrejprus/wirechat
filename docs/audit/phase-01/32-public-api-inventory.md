# 32 — Public API inventory

Baseline `b7e36f471ae90a238f90cfc2d9514b4a860e9d72`. Machine-readable: `inventories/public-api.json` (per item: file, signature, documented, tested, sensitivity, intent; class items list public methods and properties). Generator: `evidence/public-api.php` (**VERIFIED** as an inventory).

"documented" / "tested" = the name appears in an in-repo markdown file / test file. It is text evidence, not behaviour coverage; short names (e.g. `default`, `refresh`) over-count. The external documentation site was not checked (**NOT_TESTED**). No `@api` convention exists, so intent is classified by namespace (heuristic).

## Summary

| kind | items | documented | tested |
|---|--:|--:|--:|
| class | 120 | 88 | 81 |
| interface | 2 | 2 | 1 |
| enum | 28 | 4 | 18 |
| trait | 59 | 19 | 5 |
| helper | 2 | 0 | 0 |
| panel-method | 164 | 74 | 110 |
| command | 5 | 3 | 4 |
| component-alias | 40 | 25 | 14 |
| ui-event | 42 | 37 | 30 |
| broadcast-event | 8 | 8 | 8 |
| channel | 2 | 2 | 2 |
| route | 6 | 4 | 3 |
| middleware-alias | 3 | 3 | 2 |
| rate-limiter | 1 | 0 | 0 |
| blade-component | 57 | 1 | 9 |
| blade-directive | 2 | 2 | 2 |
| view-namespace | 1 | 1 | 1 |
| translation-namespace | 1 | 0 | 1 |
| config-key | 33 | 2 | 26 |
| config-key-unshipped | 13 | 1 | 5 |
| publish-tag | 8 | 4 | 8 |

## Compatibility tiers

| Tier | Surface | Notes |
|---|---|---|
| Intentional, high | `Panel` setters/getters, `PanelProvider`, `WirechatUser`, `InteractsWithWirechat` (and deprecated `Chatable`), facades, helpers, config keys, publish tags, commands, route names, channel names, event classes (their FQCN is the Echo event name), `@wirechatAssets`/`@wirechatStyles` | changes need a deprecation path |
| Intentional, high | models, policies, enums, `Http/Resources` (broadcast payload shape) | subclassed or consumed by host JS |
| Compatibility aliases | 12 legacy Livewire aliases (`WirechatServiceProvider.php:267-279`) | no deprecation notice or removal plan |
| Reachable, incidental | every public method of a Livewire component (callable from the browser), view names, Blade components, jobs, middleware classes, Panel concern traits | rename breaks published views / host overrides |
| Legacy | 13 config keys read but not shipped; static accessors on `WirechatService` | WC-ARCH-012 |

## Commands

- `wirechat:delete-expired` — src/Console/Commands/DeleteExpiredMessage.php
- `wirechat:install` — src/Console/Commands/InstallWirechat.php
- `make:wirechat-panel {id?}` — src/Console/Commands/MakePanelCommand.php
- `wirechat:setup-notifications` — src/Console/Commands/SetupNotifications.php
- `wirechat:upgrade-morph-columns {--dry-run : Show what would change without applying}` — src/Console/Commands/UpgradeMorphColumns.php


`wirechat:delete-expired` is **not registered** by the provider (not in `php artisan list`; WC-ARCH-013), and is neither documented nor tested. The other four are registered.

## Routes, channels, middleware

| kind | name | signature | file |
|---|---|---|---|
| broadcast-event | `Wirechat\Wirechat\Events\ConversationStateChanged` | broadcast name = FQCN; ShouldBroadcast ShouldRescue | src/Events/ConversationStateChanged.php |
| broadcast-event | `Wirechat\Wirechat\Events\MessageCreated` | broadcast name = FQCN; ShouldBroadcast | src/Events/MessageCreated.php |
| broadcast-event | `Wirechat\Wirechat\Events\MessageDeleted` | broadcast name = FQCN; ShouldBroadcastNow ShouldBroadcast | src/Events/MessageDeleted.php |
| broadcast-event | `Wirechat\Wirechat\Events\MessageReactionUpdated` | broadcast name = FQCN; ShouldBroadcast | src/Events/MessageReactionUpdated.php |
| broadcast-event | `Wirechat\Wirechat\Events\MessageRequestUpdated` | broadcast name = FQCN; ShouldBroadcastNow ShouldBroadcast | src/Events/MessageRequestUpdated.php |
| broadcast-event | `Wirechat\Wirechat\Events\MessageUpdated` | broadcast name = FQCN; ShouldBroadcast | src/Events/MessageUpdated.php |
| broadcast-event | `Wirechat\Wirechat\Events\NotifyParticipant` | broadcast name = FQCN; ShouldBroadcastNow ShouldBroadcast | src/Events/NotifyParticipant.php |
| broadcast-event | `Wirechat\Wirechat\Events\ParticipantStateChanged` | broadcast name = FQCN; ShouldBroadcast ShouldRescue | src/Events/ParticipantStateChanged.php |
| channel | `{panelId}.conversation.{conversationId}` |  | routes/channels.php |
| channel | `{panelId}.participant.{encodedType}.{id}` |  | routes/channels.php |
| route | `wirechat.attachment` | GET /wirechat/attachments/{attachment} | routes/web.php |
| route | `wirechat.attachment.image` | GET /wirechat/attachments/{attachment}/{size} | routes/web.php |
| route | `wirechat.{path}.chats` | GET /{path} | routes/web.php |
| route | `wirechat.{path}.chat` | GET /{path}/{conversation} | routes/web.php |
| route | `wirechat.{path}.invite.show` | GET /{path}/invites/{token} | routes/web.php |
| route | `wirechat.{path}.invite.join` | POST /{path}/invites/{token}/join | routes/web.php |
| middleware-alias | `belongsToConversation` |  | src/WirechatServiceProvider.php |
| middleware-alias | `wirechat.setPanel` |  | src/WirechatServiceProvider.php |
| middleware-alias | `wirechat.panelAccess` |  | src/WirechatServiceProvider.php |
| rate-limiter | `wirechat-invite` |  | src/WirechatServiceProvider.php |
| blade-directive | `@wirechatAssets` | (Panel|string|null $panel = null) | src/WirechatServiceProvider.php |
| blade-directive | `@wirechatStyles` | (Panel|string|null $panel = null) | src/WirechatServiceProvider.php |

Route names embed the panel **path**, not its id (`wirechat.{path}.chats`).

## Livewire component aliases

| alias | type | public actions (reachable) | public properties (locked) |
|---|---|--:|---|
| `wirechat.pages.index` | intentional | 2 | 1 (1) |
| `wirechat.pages.view` | intentional | 2 | 2 (2) |
| `wirechat.chats` | intentional | 21 | 19 (9) |
| `wirechat.chats.drawer` | intentional | 5 | 2 (1) |
| `wirechat.chats.requests` | intentional | 30 | 6 (2) |
| `wirechat.chats.settings` | intentional | 19 | 5 (2) |
| `wirechat.chats.settings.notifications` | intentional | 20 | 10 (2) |
| `wirechat.chats.settings.security-privacy` | intentional | 21 | 7 (2) |
| `wirechat.modal` | intentional | 5 | 2 (1) |
| `wirechat.new.chat` | intentional | 20 | 7 (2) |
| `wirechat.new.group` | intentional | 30 | 12 (3) |
| `wirechat.chat` | intentional | 58 | 33 (18) |
| `wirechat.chat.info` | intentional | 20 | 6 (3) |
| `wirechat.chat.group.info` | intentional | 30 | 14 (7) |
| `wirechat.chat.drawer` | intentional | 5 | 2 (1) |
| `wirechat.chat.group.members.add` | intentional | 19 | 13 (6) |
| `wirechat.chat.group.members.list` | intentional | 39 | 16 (7) |
| `wirechat.chat.group.members.past` | intentional | 15 | 11 (5) |
| `wirechat.chat.group.members.banned` | intentional | 15 | 8 (4) |
| `wirechat.chat.group.permissions` | intentional | 18 | 14 (2) |
| `wirechat.chat.group.links.links` | intentional | 15 | 7 (4) |
| `wirechat.chat.group.links.list` | intentional | 3 | 3 (3) |
| `wirechat.chat.group.links.create` | intentional | 14 | 9 (3) |
| `wirechat.chat.group.links.show` | intentional | 14 | 7 (4) |
| `wirechat.chat.group.join.lobby` | intentional | 21 | 13 (6) |
| `wirechat.chat.group.join.requests` | intentional | 19 | 9 (5) |
| `wirechat.chat.group.links.send` | intentional | 15 | 10 (5) |
| `wirechat.chat.group.add-members` | compatibility-alias | 19 | 13 (6) |
| `wirechat.chat.group.members` | compatibility-alias | 39 | 16 (7) |
| `wirechat.chat.group.past-members` | compatibility-alias | 15 | 11 (5) |
| `wirechat.chat.group.banned-members` | compatibility-alias | 15 | 8 (4) |
| `wirechat.chat.group.link.list` | compatibility-alias | 15 | 7 (4) |
| `wirechat.chat.group.link.create` | compatibility-alias | 14 | 9 (3) |
| `wirechat.chat.group.link.show` | compatibility-alias | 14 | 7 (4) |
| `wirechat.chat.group.link.send` | compatibility-alias | 15 | 10 (5) |
| `wirechat.chat.group.invite-link` | compatibility-alias | 15 | 7 (4) |
| `wirechat.chat.group.create-invite-link` | compatibility-alias | 14 | 9 (3) |
| `wirechat.chat.group.invite-link-details` | compatibility-alias | 14 | 7 (4) |
| `wirechat.chat.group.send-invite-link` | compatibility-alias | 15 | 10 (5) |
| `wirechat` | intentional | 14 | 10 (8) |

Counts include trait and base-class methods declared by the package, excluding lifecycle/`updat*`/`render*` names.

## UI events (Livewire / browser)

`activeChatDrawerComponentChanged`, `activeChatListDrawerComponentChanged`, `activeChatWidgetComponentChanged`, `activeWirechatModalComponentChanged`, `chat-closed`, `chat-deleted`, `chat-exited`, `chat-opened`, `chatDrawerClosed`, `chatsDrawerClosed`, `close-chat`, `closeChatDrawer`, `closeChatListDrawer`, `closeChatWidget`, `closeModal`, `closeWirechatModal`, `destroyChatDrawer`, `destroyChatListDrawer`, `destroyChatWidget`, `destroyWirechatModal`, `focus-input-field`, `hardRefresh`, `older-loaded`, `open-attachment`, `open-chat`, `openChatDrawer`, `openChatListDrawer`, `openChatWidget`, `openWirechatModal`, `participantsCountUpdated`, `refresh`, `refresh-chats`, `refresh-requests`, `refreshGroupInfo`, `refreshGroupInvites`, `resize`, `scroll-bottom`, `scroll-to-message`, `show-member-limit-error`, `wireChatModalClosed`, `wirechat-join-requests-banner-updated`, `wirechat-toast`

Event names mix camelCase and kebab-case and legacy `wireChat*` casing (`wireChatModalClosed`); none is declared as public or internal. Detection is regex-based: events built dynamically are missed (**STATIC_ANALYSIS_ONLY**).

## Config keys

Shipped (33): `wirechat.uses_uuid_for_conversations`, `wirechat.table_prefix`, `wirechat.models.user`, `wirechat.models.action`, `wirechat.models.attachment`, `wirechat.models.conversation`, `wirechat.models.group`, `wirechat.models.invite`, `wirechat.models.join_request`, `wirechat.models.message`, `wirechat.models.message_reaction`, `wirechat.models.message_request`, `wirechat.models.participant`, `wirechat.models.setting`, `wirechat.policies.conversation`, `wirechat.policies.group`, `wirechat.policies.message`, `wirechat.rate_limits.chats`, `wirechat.rate_limits.invites`, `wirechat.rate_limits.groups`, `wirechat.rate_limits.join_requests`, `wirechat.storage.disk`, `wirechat.storage.visibility`, `wirechat.storage.protect_attachments`, `wirechat.storage.directories.attachments`, `wirechat.encryption.enabled`, `wirechat.encryption.compression.enabled`, `wirechat.encryption.compression.min_bytes`, `wirechat.encryption.compression.level`, `wirechat.encryption.compression.require_smaller_output`, `wirechat.message_url_parsing.allow_bare_domains`, `wirechat.message_url_parsing.allowed_tlds`, `wirechat.stylesheet`

`rate_limits.*` are read dynamically (`RateLimitsActions.php:16`).

Read but not shipped: `wirechat.attachments.media_mimes`, `wirechat.attachments.file_mimes`, `wirechat.user_model`, `wirechat.attachments.storage_disk`, `wirechat.attachments.disk_visibility`, `wirechat.attachments.storage_folder`, `wirechat.color`, `wirechat.show_new_group_modal_button`, `wirechat.show_new_chat_modal_button`, `wirechat.max_group_members`, `wirechat.broadcasting.messages_queue`, `wirechat.broadcasting.notifications_queue`, `wirechat.uuids`

## Publish tags, namespaces

Tags: `wirechat-views`, `wirechat-assets`, `laravel-assets`, `wirechat-translations`, `wirechat-config`, `wirechat-migrations`, `wirechat-update-morphs-migration`, `wirechat-upgrade-0.4`. View and translation namespace `wirechat::` (locales de, en, fr, tr). Blade components: 57 under `x-wirechat::`.

## Strengths

- Broadcast events and channels are all named in docs and tests; publish tags are covered by `PackageBoundaryTest`.
- Legacy aliases and config keys are kept, so upgrades do not break hosts.

## Recommendations (phase 39/03)

- Declare the supported surface (which events, components, views, classes) and mark the rest `@internal`.
- Document the config keys and Blade components intended for hosts; give legacy aliases and accessors a deprecation timeline.
- Add a signature-snapshot test over `Panel`, the trait and the contract.
