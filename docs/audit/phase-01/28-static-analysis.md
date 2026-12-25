# 28. Static analysis

Baseline `b7e36f4`. PHPStan 2.4.1 with Larastan 3.16.0; Pint 1.33.0.

## Results

| Check | Scope | Result | Status |
| --- | --- | --- | --- |
| `phpstan analyse` (project config) | `src/` only, level 5, bleeding edge | 0 errors | VERIFIED |
| same rules, level 5 | `config/`, `routes/web.php`, `routes/channels.php`, `database/migrations/` (not in the configured paths) | 2 errors, both `variable.unused` | VERIFIED |
| `pint --test` (preset `laravel`) | repository | passed | VERIFIED |
| `php -l` | 521 tracked `*.php` files (stubs excluded) | 0 failures | VERIFIED |

The two errors: `database/migrations/2024_11_01_000006_create_wirechat_actions_table.php:15` (`$usesUuid`), `database/migrations/2026_12_25_000002_add_wirechat_performance_indexes.php:32` (`$columns`).

## What higher levels would report (`src/`, context only, not defects)

| Level | Errors | Largest groups |
| --- | ---: | --- |
| 6 | 656 | missingType.iterableValue 173, missingType.return 167, missingType.parameter 108, missingType.generics 84 |
| 8 | 1217 | method.nonObject 394, then the missingType groups, argument.type 109 |
| 10 | 2308 | method.nonObject 756, argument.type 354 |

## Configuration (`phpstan.neon`)

- Global ignores by regex: `wirechat_name`, `wirechat_avatar_url`, any `belongsToConversation` call, any unused trait. The unused-trait ignore also hides dead traits.
- No baseline file.
- `tests/`, `app/`, views are not analysed.
- Architecture tests (`tests/Unit/ArchTest.php`) add a few rules (no `dd`/`dump`/`die`, trait usage boundaries).

## Strengths

- A clean level 5 run without a baseline, clean style, no syntax errors.

## Recommendations (phase 35)

- Add `database/migrations`, `config`, `routes` to `paths` and remove the two unused variables.
- Raise to level 6 with a temporary baseline; `method.nonObject` (level 8) is the group most likely to hold real null bugs.
