# 31. Package compatibility and installation

Baseline `b7e36f4`. Clean host: `composer create-project laravel/laravel` (Laravel 13.49.0, SQLite), package added as a path repository with `symlink: false` (mirrored copy, `export-ignore` honoured). Steps and results below are VERIFIED unless marked.

## Which code `composer require wirechat/wirechat` installs (VERIFIED, 2026-12-25)

Packagist serves `wirechat/wirechat` v0.6.0 from the upstream repository (`php ^8.2`, Laravel 11-13, Livewire 3 or 4). This tree has other requirements (PHP 8.6, Laravel 13, Livewire 4), the same package name, no tag (in the local clones), and no README instruction for installing it. A dry run in the clean host locked the upstream v0.6.0. Installing this code needs a `repositories` entry and a `@dev` (or tag) constraint (WC-COMPAT-001).

## What `README.md` documents against what was needed

`README.md` has requirements, stylesheet and asset notes, and contributor setup. It has no install section; it links to the upstream documentation site (not verified by this audit).

| Step needed in the clean host | In README |
| --- | --- |
| Add the repository for this fork, `composer require` | no |
| `php artisan wirechat:install` | mentioned in the stylesheet section only |
| `php artisan migrate` (the installer publishes, never migrates) | no (contributor setup only) |
| User model: `implements WirechatUser`, `use InteractsWithWirechat`, write `canCreateChats()`, `canCreateGroups()`, `canAccessWirechatPanel()` | no |
| A `login` route (the generated panel uses `auth`) | no |
| `npm install && npm run build` in the host | no |
| Broadcasting (Echo, a broadcaster) and a queue worker for realtime | no |
| Republish migrations after an update | no (CHANGELOG entries only) |

## Lifecycle (existing)

```mermaid
sequenceDiagram
  participant Dev
  participant Composer
  participant Artisan
  participant App as Host app
  Dev->>Composer: composer require (path repo)
  Composer->>App: package:discover (WirechatServiceProvider)
  Composer->>App: vendor:publish laravel-assets (dist/)
  Dev->>Artisan: wirechat:install
  Artisan->>App: InstallWirechat: config, assets, storage:link, migrations
  Artisan->>App: make:wirechat-panel chats (bootstrap/providers.php)
  Artisan->>App: configureStylesheet()
  Dev->>Artisan: migrate
  Dev->>App: User contract and trait, login, npm run build
```

## Installation results

| Check | Result |
| --- | --- |
| `composer require` (mirrored path) | exit 0; 2 packages added; provider discovered |
| `artisan list` | `wirechat:install`, `wirechat:setup-notifications`, `wirechat:upgrade-morph-columns`, `make:wirechat-panel`. `wirechat:delete-expired` is absent (WC-COMPAT-002) |
| `wirechat:install --no-interaction` | exit 0; config, 12 migrations, assets, storage link, `ChatsPanelProvider`, stylesheet import |
| Second run | idempotent: config and panel kept, no duplicate import or migration |
| `migrate` on fresh SQLite | 15 migrations ran (3 Laravel + 12 Wirechat) |
| Publish tags `wirechat-views`, `-translations`, `-update-morphs-migration`, `-upgrade-0.4` | published (the two upgrade migrations were not executed: NOT_TESTED) |
| Routes | `chats`, `chats/{conversation}`, invite show and join, two attachment routes |
| `GET /chats`, no `login` route | 500 `Route [login] not defined` (Laravel default behaviour; host step) |
| Signed in, user without the trait | 500 `BadMethodCallException` for `canAccessWirechatPanel()` (`src/Middleware/EnsureWirechatPanelAccess.php`) |
| Trait without the three `can*` methods | PHP fatal "contains 3 abstract methods" |
| Signed in, contract implemented, host assets built | `/chats` 200 (57 kB), `/chats/1` 200 (132 kB); package font, picker and emoji data 200 |
| `config:cache`, `route:cache`, `view:cache` | exit 0; pages 200 afterwards; both panel broadcast channels still registered |
| `wirechat:setup-notifications` | creates `public/js/wirechat/sw.js` and `public/sw.js` |
| `Conversation::factory()` in the host | `Class "...Database\Factories\ConversationFactory" not found` (WC-COMPAT-003) |
| Page request before `npm run build`; realtime, browser rendering, widget mode in the host | NOT_TESTED |
| Upgrade from upstream 0.6.x data | NOT_TESTED |

The host's npm install and build succeeded with its default packages (Tailwind 4, Vite 8). The stylesheet import added by the installer worked unchanged.

## Distribution archive (`git archive`, VERIFIED)

406 files, 4.1 MB installed. Besides runtime files it ships `GATES.md` (two absolute paths of a developer machine), `TASKS.md`, `AGENTS.md`, `docs/` (14 files), `composer.lock`, `phpunit.xml`, `phpstan.neon`, `wirechat-preview.png`, `database/.DS_Store`, `database/factories/AttachmentFactory.php`, `database/seeders/ParticipantSeeder.php` (WC-COMPAT-004). The demo application itself is correctly excluded (`.gitattributes`; `tests/Feature/PackageBoundaryTest.php` guards publish tags).

## Compatibility matrix

| Axis | Tested | Status |
| --- | --- | --- |
| PHP 8.6.0 | yes | VERIFIED |
| Laravel 13.49.0 and 13.47.0 (lowest) | full suite | VERIFIED |
| Livewire 4.4.13 | yes (both lowest and latest) | VERIFIED |
| SQLite 3.45 | full suite | VERIFIED |
| MariaDB 11.8, PostgreSQL 17.2 | 315-test subset (27); migrations run | VERIFIED_WITH_LIMITATIONS; WC-COMPAT-006, -007 |
| MySQL | no binary | NOT_TESTED |

## Strengths

- Auto-discovery, installer idempotence, cache commands and channel registration under `route:cache` all work.
- The installer wires the stylesheet and assets with no manual edit.

## Recommendations

- Decide the identity of the fork: new package name or tagged releases plus install instructions.
- Add an install section covering every row of the table above.
- Register or delete `wirechat:delete-expired`; document scheduling.
- Extend `.gitattributes` for the files listed.
