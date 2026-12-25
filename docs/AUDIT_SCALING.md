# Audit supplement: scaling at volume and claim check (2026-12-25)

Measured and checked at `fd4b684`. `main` kept moving while this ran (`95104aa` when written), with work from parallel sessions.

This is a supplement, not the audit. The phase 01 baseline audit is in `docs/audit/phase-01/` (in progress in another session). It independently found issue 1 (`WC-DB-001`), issue 3 (`WC-LW-004`, verified there) and the missing `participant_id` index (`WC-DB-003`); use its ids. What is added here: volume measurements (1M messages, 1000 loaded) and verdicts on a pasted external analysis. See also `PERFORMANCE_REPORT.md` and `docs/architecture/` on branch `architecture-modernization`.

## Checks

PHP 8.6.0, at `fd4b684`. JS tests, `npm audit`, the asset build, PHPStan and Pint were not run here; see the phase 01 audit. `pest --parallel` with a 1 GB memory limit: 1773 passed, 2 skipped. With the default 128 MB a worker ran out of memory in `tests/Feature/Chat/Group/InfoTest.php` (the file passes alone, 70 tests).

Timings below were taken on a loaded machine (load 26-112 on 10 cores). Rely on query counts, bytes and plans.

## Issues, most important first

Rechecked by search at `79796c3`: issues 3, 7, 8, 9, 10 and 11 are still present; line numbers match. Of the architecture audit's B1-B11, commits on `main` address at least B2, B10 and B11 (by commit title, not re-verified).

Issue 1 grows with the number of "delete for me" rows. The local database holds 11 messages and 1 such row, so it has no effect there today.

| # | Issue | Evidence | Possible fix | Status |
|---|---|---|---|---|
| 1 | SQLite picks `actions (type)` for lookups by `actionable_id, actionable_type, type`, so each checked row walks every "delete for me" row | 1M messages, 10,000 delete actions: one chat list open took 394 s (one sample) | Additive migration: index `(actionable_id, actionable_type, type)`; `ANALYZE` / `PRAGMA optimize` also removes it | `WC-DB-001`. Plan and index effect rechecked; the 394 s run was not repeated |
| 2 | Loaded messages are not capped; the whole window renders on every request | 1000 loaded: 17 MB response per request, one query per loaded day (267 with 4 messages a day), about 55 MB per refresh | Sliding window; `$loadedMessages` is public and read by published views, so this needs a compatibility plan | Measured |
| 3 | After a reconnect at most loaded + 10 messages are fetched, then the whole conversation is marked read | `Chat.php:1149`, `Chat.php:1895`, `Conversation::markAsRead()` | Mark read only up to what was loaded, or fetch the rest first | `WC-LW-004`, verified there |
| 4 | Loaded conversations are not capped; an incoming message reloads all of them | 1000 loaded: 4.9 MB response, 5,502 models, queries stay at 10 | Refresh only the changed row | Measured |
| 5 | `latestOfMany` last message reads every message of each listed conversation | About 0.7-1.1 s on the 1M data set even with statistics or the index | Different query or stored last message id | Measured |
| 6 | SQLite prefers `participants (exited_at)` over the conversation index | Participants load 55-159 ms, 0.05-0.08 ms without that index | Drop it, after checking the other code paths | Measured on a scratch copy only |
| 7 | `wirechat:delete-expired` is not registered | I-01 in the architecture audit; still absent from the service provider | Register the command | Confirmed by search |
| 8 | A second tab or device of the sender ignores own messages and deletions | `Chat.php:208`, `Chat.php:260` | See B1 | Read from code |
| 9 | `sendLike` has no retry key or transaction; send has no SQLite busy retry | `Chat.php` `sendLike`, `persistSend` | | Read from code |
| 10 | `composer test` rewrites files (`pint` without `--test`); no CI | `composer.json` | `pint --test` in `test` | Read from code |
| 11 | Composer scripts set `core.hooksPath` to `.githooks`, which does not exist, so hooks in `.git/hooks` do not run | `composer.json`, local git config | Add the folder or remove the script line | Confirmed |

## The pasted analysis (made on `ef28fb13`)

| Claim | Verdict |
|---|---|
| Unbounded loaded messages and conversation ids | Confirmed (issues 2, 4). Both properties are `#[Locked]`; membership is rechecked on each render |
| Panel `modifyConversationsQuery` and list filters | Applied only when ids are first listed, not on later renders |
| Schema column listing repeated per search | Confirmed, also in the member lists; cost not measured |
| `LIKE '%term%'` search | Confirmed. No minimum length; default user search is capped at 20, a custom callback and banned-member search are not |
| Missing indexes | Mostly already present. `conversations (updated_at, created_at, id)` did not change any plan and made updates about 3.5 times slower: do not add |
| `messages.participant_id` | Has no index. No measured query needed one; cascade delete not checked |
| Livewire 4 features | `#[Locked]`, `#[Computed]`, `wire:key` in use; no islands (prototype measured and not adopted) |
| Resync and event deduplication after reconnect | Already present; see issue 3 for its limit |
| Send idempotency, transaction, file cleanup | Present for `sendMessage`, not for `sendLike`; the retry lock is skipped without a working cache lock |
| `AGENTS.md` out of sync | Lists nothing false, but omits newer panel options, config keys and model overrides |
| SQL performance not measured | Partly: small data sets were measured before; large ones are measured here |

## Not measured

Browser rendering and network, Reverb, queue fan-out, concurrent writers and SQLite lock waits, chat list beyond 20 loaded on the 1M data set, MySQL and PostgreSQL (production is SQLite).

## Method

Scripts, results and the seeded database were in a temporary session folder (`/private/tmp/claude-501/s/075167237302/scratchpad/`) and are not part of the repository. Data set: 1,000,000 messages (100,000 in one conversation), 100,000 users and conversations, 290,048 participants.
