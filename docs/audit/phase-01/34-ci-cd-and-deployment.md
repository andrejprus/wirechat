# 34. CI/CD and deployment

## Facts (VERIFIED at the SHA)

| Mechanism | Present | What runs automatically |
| --- | --- | --- |
| `.github/workflows` | no | nothing |
| Dependabot / Renovate | no | nothing |
| `.githooks/` | no | nothing |
| Dockerfile / compose | no | nothing |
| Release tags | none in the repository | nothing |
| `composer.json` scripts | yes | see below |

- `post-install-cmd` and `post-update-cmd` run `git config core.hooksPath .githooks || true` (`composer.json:66-71`). The directory does not exist. A contributor who runs `composer install` therefore has Git look for hooks in a missing directory: the hooks in `.git/hooks` stop running, silently (WC-CI-002).
- `composer test` runs `pest --parallel`, then `pint` in **write** mode, then `phpstan analyse` (`composer.json:83-87`). `README.md` recommends it as a pre-pull-request check (WC-CI-003).
- `post-autoload-dump` runs Testbench `package:purge-skeleton` and `package:discover` (root package only).
- `tests/JavaScript/*.mjs` (23 tests, pass with `node --test`) is wired to no npm or Composer script, so nothing runs it (WC-CI-004).
- `scripts/verify-preview.sh`, `verify-realtime.php`, `verify-sqlite.mjs` check the local demo; not run by this agent (NOT_TESTED).
- `npm run build` must be run by hand and `dist/` committed; no check that `dist/` matches `package-lock.json`. At the SHA it does (see 15).

`CHANGELOG.md` mentions earlier workflow fixes on upstream branches, but no workflow exists in this tree. WC-CI-001.

## Deployment requirements for a host (STATIC_ANALYSIS_ONLY unless noted)

- Publish assets after install and update (`laravel-assets` tag does it in a standard host: VERIFIED in 31).
- Publish and run new migrations after an update; the package does not load migrations itself.
- Queue worker and a broadcaster for realtime; without them the chat works on reload only.
- `config:cache`, `route:cache`, `view:cache` succeed and the pages still answer 200; broadcast channels stay registered (VERIFIED in 31).
- Demo hosting notes: `docs/livewire/HOSTING.md` (not re-verified here).

## Strengths

- The build of shipped assets is reproducible byte for byte.
- Tests need no services: in-memory SQLite, `sync` queue, Vite disabled.

## Recommendations (proposed, phase 36)

1. CI: `pest` (serial and parallel), `pint --test`, `phpstan analyse`, `node --test tests/JavaScript`, `composer audit`, `npm audit`.
2. Matrix: PHP 8.6; lowest and latest dependencies; SQLite, MariaDB or MySQL, PostgreSQL.
3. `npm ci && npm run build && git diff --exit-code dist/`.
4. A job that installs the `git archive` into a fresh Laravel app.
5. Remove the `core.hooksPath` lines or add the hooks; make `composer test` use `pint --test`.
