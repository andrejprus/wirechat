# 33. Documentation review

Commit `b7e36f4`. Script: `evidence/F-docs-check.php`.

## Verified claims (VERIFIED)

| Claim | Result |
|---|---|
| Relative links in 19 Markdown files | none broken (anchors and external links NOT_TESTED) |
| Backticked repository paths in AGENTS, README, COMPONENTS, DESIGN_SYSTEM, HOSTING | all exist (`config/livewire.php` in HOSTING is a host file) |
| 39 panel methods listed in AGENTS.md | all public on `Panel` |
| Component aliases and middleware aliases named in AGENTS.md | registered (`src/WirechatServiceProvider.php:232-311`) |
| README: PHP 8.6, Laravel 13, Livewire 4 | consistent; `composer.json` requires Livewire `^4.4.13`, README says only "4" |
| README: stylesheet ships as `app.scss`, valid CSS, no CDN assets | confirmed (documents 14, 12) |
| DESIGN_SYSTEM: AA contrast with the default palette | no axe contrast violation reported on scanned states (`incomplete` not recorded) |
| DESIGN_SYSTEM: visible keyboard focus on controls | not met everywhere (WC-A11Y-001) |
| COMPONENTS: partial composers | matches the provider |

## Drift and gaps

- AGENTS.md panel option list omits 23 fluent methods, among them `liveUpdates`, `messageRequests`, `messageReactions`, `editMessageAction`, `copyMessageAction`, `maxMessageLength`, `settings`, `colorTone` (WC-DOC-002, with the next item).
- AGENTS.md "Configuration Surface" omits `policies`, `rate_limits`, `encryption`, `message_url_parsing`, `stylesheet`; the model override list omits `message_reaction`, `message_request`, `setting`.
- COMPONENTS.md says "all are anonymous components" and does not list `live` or `placeholders.chat` (WC-DOC-004).
- README lists `composer test` among the pre-PR checks; that script runs `pint` in write mode (`composer.json:79-83`). It does not document `make:wirechat-panel`, `wirechat:setup-notifications`, `wirechat:delete-expired` or `wirechat:upgrade-morph-columns`, or queue/broadcast setup for installers; it links an external site for that (content NOT_TESTED) (WC-DOC-003).
- The distribution archive includes `GATES.md`, `TASKS.md`, `AGENTS.md`, `docs/` and `wirechat-preview.png`. `GATES.md` contains developer-machine absolute paths (WC-DOC-001).
- `docs/LARAVEL_UPGRADE_PLAN.md` is in Russian while the other documents are English.
- `docs/MODERNIZATION_*`, `docs/PERFORMANCE_REPORT.md`, `docs/livewire/*` are dated records of past work; their numbers were not re-verified here (NOT_TESTED).

## Proposed AGENTS.md changes (proposal only; not applied)

1. Replace the hand-kept panel method list with a pointer to `src/Panel/Concerns/`, or generate it.
2. Add the missing config keys and model override keys.
3. Add rules that this audit's findings suggest: every focusable control needs a `focus-visible` style; `Livewire`/Echo subscriptions must be released, including channel leave; timers that reset state must be cancellable.
4. State that `composer test` rewrites files; list `pint --test` for verification.
5. Say that browser behaviour (`wire:navigate`, widget open/close) is not covered by Pest and how to check it.

## Strengths

AGENTS.md states architecture rules that the code largely follows (no `@php`, no CDN, panel-aware design); DESIGN_SYSTEM gives concrete contrast and class rules; README explains the SCSS/Tailwind and offline-asset cases precisely.

## Recommendations

- Export-ignore `GATES.md` and `TASKS.md` (Phase 04/39).
- Add an installer section for queues, broadcasting and commands to README (Phase 39).
