# 03. Dependency audit (Composer and npm)

Raw numbers: `metrics/dependencies.json` (script: `evidence/dependencies.py`). Registry data as of 2026-12-25.

## Composer (VERIFIED)

- `composer validate --strict`: passed. `composer check-platform-reqs`: passed. `composer audit`: no advisories, no abandoned packages reported.
- Lock: 75 runtime and 80 dev packages. No `minimum-stability` override (`stable`).
- `composer outdated --direct`: everything up to date.

| Direct dependency | Constraint | Locked |
| --- | --- | --- |
| php | `^8.6` | 8.6.0 |
| laravel/framework | `^13.47` | 13.49.0 |
| livewire/livewire | `^4.4.13` | 4.4.13 |
| laravel/prompts | `^0.3.5` | 0.3.29 |
| orchestra/testbench | `^11.0` | 11.5.1 |
| pestphp/pest | `^5.0` | 5.5.0 |
| pestphp/pest-plugin-laravel | `^5.0` | 5.0.1 |
| larastan/larastan | `^3.0` | 3.16.0 |
| laravel/pint | `^1.29` | 1.33.0 |
| laravel/reverb | `^1.15` | 1.15.0 |
| christophrumpel/missing-livewire-assertions | `^4.0` | 4.0.1 |
| intervention/image | `^4.2` (dev, also `suggest`) | 4.4.4 |

Transitive packages behind latest (6, none with an advisory): brianium/paratest 7.29.0 to 7.31.0, guzzlehttp/promises 3.2.0 to 3.2.1, guzzlehttp/psr7 3.7.0 to 3.8.0, iamcal/sql-parser 0.7 to 0.8, phpunit/phpunit 13.4.7 to 13.5.6, voku/portable-ascii 2.1.1 to 3.1.5.

Licences in the installed tree: MIT 122, BSD-3-Clause 32, Apache-2.0 1; `nette/schema` and `nette/utils` are BSD-3-Clause or GPL (choice of licence, BSD applies).

Notes:
- `laravel/framework` 13.49.0 itself requires `laravel/prompts ^0.3.25`, so the declared floor `^0.3.5` cannot be reached (lowest resolution picked 0.3.25). Cosmetic.
- `--prefer-lowest --prefer-stable` resolves without advisory blocks: framework 13.47.0, livewire 4.4.13, prompts 0.3.25, testbench 11.0.0, pest 5.2.1 (VERIFIED, resolution and install; suite result in 27).
- `src/` uses `clamp()` (`src/Services/WirechatEncryption.php:351`), a PHP 8.6 function, so `^8.6` is a real floor, not only a policy.

## Lockfile policy

`composer.lock` and `package-lock.json` are tracked. For a library the lock only pins the repository's own development and demo installs; consumers resolve from `composer.json`. It is not `export-ignore`d, so it ships in the distribution archive (WC-COMPAT-004). Nothing tests the dependency floors regularly (no CI, see 34).

## npm (VERIFIED)

- `npm ci` from the lock: 59 packages, exit 0. npm 12 blocked the install scripts of `@parcel/watcher` and `fsevents`; the build succeeds without them.
- `npm audit`: 0 vulnerabilities. 129 lock entries.
- `package.json` is `private` with dev dependencies only; consumers never run it. `dist/` is committed.
- Outdated direct (major only): `@fontsource/figtree` 5.3.1 to 6.0.0, `sass-embedded` 1.109.0 to 2.3.0.
- `npm ls` after `npm ci` marks several optional native packages (`@parcel/watcher*`, `chokidar`, `sass`, ...) "extraneous". Toolchain noise, not a package defect.

## Drift in `docs/DEPENDENCY_AUDIT.md`

Re-run results agree on: no advisories, direct Composer packages current, the two npm majors, reproducible `dist/`. Differences today: it reports `league/commonmark` as updated and 153 locked packages; the lock has 155.

## Strengths

- Three runtime requirements only; no unused direct dependency found by `docs/DEPENDENCY_AUDIT.md` (lead, not re-verified here).
- No advisories in either ecosystem; lock is current.

## Recommendations

- Run a lowest-and-latest matrix in CI (phase 36).
- Decide the two npm majors separately; `@fontsource/figtree` 6 changes files that are committed in `dist/`.
