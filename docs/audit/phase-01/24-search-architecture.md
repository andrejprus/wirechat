# 24. Search architecture

Baseline `b7e36f4`. Measured on SQLite 3.45.2, `evidence/QueryWorkflowsTest.php`, `evidence/ConsistencyProbesTest.php`.

## Facts

### Search surfaces

| Surface | Entry point | What it searches | Bound | Queries (MEASURED, small data) |
|---|---|---|---|---|
| Chat list | `Chats::applySearchConditions()` (`src/Livewire/Chats/Chats.php:392-447`) | peer user attributes, own self-chat, group `name` and `description` | page of 10, cursor | 14 |
| New chat, new group, add members, send invite | `Panel::searchUsers()` (`src/Panel/Concerns/HasUsersSearch.php:28-64`) or the host's `searchUsersUsing()` | user model, `searchableAttributes()` (default `name`) | default: 20 rows, no `ORDER BY`; host callback: whatever it returns | 1 (new chat), 11 (add members) |
| Members | `Members::loadParticipants()` (`Members.php:178-227`) | participant user attributes | 10 per page | 8 |
| Past members | `PastMembers::loadPastMembers()` (`PastMembers.php:100-154`) | same | paginated | 14 |
| Banned members | `Banned::loadBannedMembers()` (`Banned.php:106-135`) | same | **none** (`get()`) | 12 |
| Message text | none | NOT_APPLICABLE: there is no message search; bodies may be encrypted at rest | | |

### Matching

`Support\Like::orWhereContains()` (`src/Support/Like.php:30-53`) builds `like '%needle%' escape '!'`; `%`, `_` and `!` are literal. On SQLite both sides are case-folded by a PHP function `wirechat_fold` registered on the PDO (UTF-8 aware; a PDO not created by `PDO::connect()` falls back to ASCII-only folding). Needles whose pattern exceeds SQLite's 50 000 bytes match nothing. VERIFIED: `PROBE b` finds `Probe B`; `probe%` finds nothing.

### Query shape of the chat-list search (MEASURED)

1. `select distinct "participantable_type" from "wirechat_participants"`: `whereHas('participantable')` on a morphTo makes Eloquent read every distinct type of the whole table, without any condition, on each search (`SCAN ... USING COVERING INDEX wirechat_participants_morph_idx`, temp b-tree for DISTINCT).
2. Two schema introspection queries (`pragma_table_xinfo`, `sqlite_master`) from `columnExists()` (`Chats.php:449-454`); cached for one request only.
3. The page query: `whereHasParticipant` on the user, then `exists` per candidate conversation over participants, users (with `wirechat_fold` on every attribute) and groups.

The default scopes `withoutDeleted()` and `withoutBlanks()` are replaced by `withDeleted()` while searching, so deleted and empty chats are found on purpose. `scopeWithDeleted` adds `or conversation_deleted_at is not null` inside its `exists` (`Conversation.php:815-818`); it stays correlated and grouped (checked in the emitted SQL), so it widens nothing beyond the user's own conversations, which `whereHasParticipant` already enforces.

### Cost

`%needle%` through a PHP function cannot use a B-tree index. Cost grows with the user's conversations (each candidate evaluates the peer), and for the default user search with the whole users table until 20 rows match. Growth of the chat-list search query count: constant (14) from 1 to 500 conversations; time on the loaded machine is too noisy to quote.

## Strengths

- Wildcards are escaped; needle length is guarded; non-ASCII case folding works on SQLite.
- Host hooks exist (`searchableAttributes`, `searchUsersUsing`, `modifyConversationsQuery`).
- Chat list and member searches are paginated; search does not add per-row queries.

## Risks

| Item | Status | Finding |
|---|---|---|
| Unscoped `distinct participantable_type` scan per search | MEASURED | WC-SEARCH-001 |
| Default user search: no ordering, limited to 20 before permission filtering, so allowed matches can be missed (`New\Chat::messageableSearchResultModels`, `New/Chat.php:85-92`) | STATIC_ANALYSIS_ONLY | WC-SEARCH-002 |
| The default user search does not check that a searchable attribute is a column; the chat list does | STATIC_ANALYSIS_ONLY | WC-SEARCH-003 |

## Recommendations (not implemented)

1. Use `whereHasMorph('participantable', $types)` with the panel's known participant types instead of the discovery query (phase 20).
2. Give the default user search a stable order and filter before limiting, or page it (phase 20).
3. For large installations offer a search callback contract backed by an indexed column or SQLite FTS5 with the `trigram` tokenizer; optional, not a package default (phase 20).
