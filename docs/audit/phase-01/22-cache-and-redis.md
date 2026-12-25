# 22. Caches, memoization and Redis

Baseline `b7e36f4`. The package has no direct Redis code; it uses whatever cache, queue and rate-limiter stores the host configures.

## Facts

| Cache | Key | Scope / lifetime | Invalidation | Isolation / long-lived worker | Status |
|---|---|---|---|---|---|
| Send retry marker + lock (`Chat.php:443-485`) | `wirechat:send-retry:<sha256>` | store; 600 s / 120 s | expiry | includes conversation and participant | STATIC_ANALYSIS_ONLY; `Chat/SendRetryTest` |
| Delivered participants (`NotifyParticipants`) | `wirechat:notified:<job uuid>` | store; 120 s; written only on exception | expiry | per job | STATIC_ANALYSIS_ONLY |
| Rate limits | `send-message:<type>:<id>`, `wirechat:<action>:<type>:<id>`, invite route by ip+token | 60 s | expiry | per user and type | `Security/LimitsTest` |
| `Message::$groupInvitePreviewCache` (`Message.php:80,521-540`) | `panel:token` | **PHP process**, unbounded | none | not per request; stale name (also cover URL and member count) | VERIFIED for the name (WC-CACHE-001) |
| `Message::$groupInviteTokenCache` (`:82,573-577`) | `panel:messageId:md5(body)` | process, unbounded | none | grows with messages rendered | STATIC_ANALYSIS_ONLY |
| `Support\Like::$prepared` | `WeakMap` per connection object | process | follows the object | bounded | STATIC_ANALYSIS_ONLY |
| `PanelRegistry` singleton (`currentPanel`) | - | process | only `setCurrent()` | under a long-lived worker the previous request's panel stays until reset | STATIC_ANALYSIS_ONLY, MEDIUM (WC-CACHE-002) |
| `ColorService::$colors` singleton | palette name | process | overwritten by `register()` | panel colors merge across panels | STATIC_ANALYSIS_ONLY |
| `WirechatService::$tableNames` | model key | process | `resetTableNameCache()` | config-derived | STATIC_ANALYSIS_ONLY |
| `LiveUpdates` (scoped) | conversation / participant | request or job | cleared by `flush()` | isolated | `LiveUpdatesTest:135` |
| `#[Computed]` in components | property | one request | `unset()` | per component | STATIC_ANALYSIS_ONLY |
| Loaded relations (participants, group) | model | one request | `unsetRelation` | per user request | STATIC_ANALYSIS_ONLY |
| `??=` request memos: `Chats` panel flags (`Chats.php:379-383`), member collections (`Members.php:184`, `PastMembers.php:106`), group-add setting (`ProtectsGroupAddPrivacy.php:82`) | property / model | one request | - | per component | STATIC_ANALYSIS_ONLY |
| Schema column lists in search | table | one method call | - | queried again on every search render | STATIC_ANALYSIS_ONLY |
| Thumbnails on disk | `<file>.<size>.webp` | until source deleted | with source | same access check as source | `ImageThumbnailsTest` |
| Browser | attachment `max-age=300`; `temporaryUrl` 5 min; `window.wirechatNotificationListeners` | browser | - | `private` | STATIC_ANALYSIS_ONLY |
| Session | `wirechat_pending_*` | session | consumed | per user | `Upgrade/CacheAndSessionTest` |

Cached values are scalars or arrays; sending a message caches no objects (`Upgrade/CacheAndSessionTest.php:16`). Without a lock-capable or reachable cache, sending still works without retry protection (`SendRetryTest.php:57`).

Separate from caching: `groupInvitePreview()` does not check `isActive()`/`revoked_at`, so a revoked invite still shows a preview card (STATIC_ANALYSIS_ONLY). Following the link is refused by `InviteRequest`.

The package declares no Octane support; rows about long-lived workers matter for Octane or for queue workers that render previews.

## Strengths
Few caches, user-scoped keys, short lifetimes, cache failures do not break sending or hide job errors.

## Recommendations (not implemented)
- Phase 16: move the two static caches to a scoped service (or flush per request/job); reset the current panel between requests and jobs.
