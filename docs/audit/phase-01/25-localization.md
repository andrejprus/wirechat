# 25. Localization

Commit `b7e36f4`. Script: `evidence/F-i18n-audit.php` (report `F-i18n-report.json`). Scope: package `lang/` only; `resources/demo/lang` excluded.

## Coverage (VERIFIED)

| Locale | Keys | Coverage of `en` | Missing | Extra | Placeholder mismatch (case-insensitive) | Identical to `en` | Empty |
|---|---|---|---|---|---|---|---|
| en | 479 | 479/479 | 0 | 0 | 0 | - | 0 |
| de | 479 | 479/479 | 0 | 0 | 0 | 8 | 0 |
| fr | 479 | 479/479 | 0 | 0 | 0 | 12 | 0 |
| tr | 479 | 479/479 | 0 | 0 | 0 | 2 | 0 |

- `de` uses `:Sender`, `:Receiver`, `:Participant` in 4 strings. Laravel upper-cases the first letter of the value for these; this changes how a lower-case user name is shown in German only.
- `tr` has one plural segment in 3 `trans_choice` strings; Turkish uses one form after numbers. Not a defect.
- Identical-to-English values are mostly shared words ("Admin", "Notifications"); no translation-quality review was done (NOT_TESTED).

## Usage against definitions

- 406 distinct literal keys used in `src/`, `resources/views`, `routes`; none undefined in `en`. VERIFIED (literal keys only)
- 10 call sites build keys dynamically (`errors.{$action}_*`, `chats.settings.notifications.options.*`, `chat.group.add_members.messages.*`, invite expiry options).
- 73 `en` keys have no literal use; 46 remain after excluding the dynamic prefixes, e.g. `chat.group.blocked_members.*` and most `chat.group.invite_link.page.*`. Candidates, not proven dead: published host views may use them (WC-I18N-002). STATIC_ANALYSIS_ONLY
- Hard-coded user-facing text in views: none found (`F-hardcoded-strings.py`; its only hits are JavaScript object lines of `localize-times-js.blade.php`). Heuristic scan. VERIFIED_WITH_LIMITATIONS
- Exception messages in `src/` are English; they are developer-facing except `abort(403, 'Forbidden')` (`src/Middleware/BelongsToConversation.php:27`).

## Dates and numbers

- Message times and day separators are formatted in the browser with `Intl` using `<html lang>` and the browser time zone (`chat/partials/localize-times-js.blade.php`); server `H:i` is the fallback.
- `resources/views/livewire/chat/group/links/show.blade.php:31` uses `format('M j, Y g:i A')`, which gives English month names and a 12-hour clock in every locale (WC-I18N-003). STATIC_ANALYSIS_ONLY

## RTL

- No shipped locale is right-to-left, the package layout sets `lang` but no `dir` (`resources/views/layouts/app.blade.php:2`), and views use about 108 physical-direction utilities against 30 logical ones (approximate grep). MEASURED
- With `dir="rtl"` forced on the demo, the flex layout mirrored and stayed usable; bubble corners, punctuation of English text and some spacing did not adapt. VERIFIED_WITH_LIMITATIONS (desktop, chat view only) (WC-I18N-001)
- Arabic name and messages do not overflow the LTR layout at 375 and 1280 px. Message bodies carry no `dir="auto"`: a sentence-final period of an Arabic message is shown on the wrong (right) side (`evidence/F-rtl-text-375.png`). VERIFIED (WC-I18N-001)

## Strengths

Full key and placeholder parity across four locales; no undefined keys; client-side locale-aware times.

## Recommendations

- Add a test for key and placeholder parity (the script can be the base) (Phase 31).
- Add `dir="auto"` to names and message bodies. Decide whether RTL is supported; if so set `dir` and move to logical utilities (Phase 31).
