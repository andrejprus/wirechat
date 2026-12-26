# 10 · Chat list search: behaviour inventory

`:N` is a line of `app/Livewire/Chats/Chats.php`. Nothing was executed.

## Input and state

| Behaviour | Where | Tests |
|---|---|---|
| `wire:model.live.debounce`, `maxlength=100` | `header.blade.php:115` | |
| Non-strings and disabled search become null; cut to 100 characters | :466-470 | `ListStateTest.php:67`; `ChatsSearchSessionTest.php:72` |
| Remembered in the session, scoped by panel, guard, account type/key, widget | :42, :184-197 | `ChatsSearchSessionTest.php:26-68`; `ListStateTest.php:44` |
| Disabling search drops the term on the next request | :167-170 | `ListStateTest.php:76` |
| Change resets to page 1, then tries an island-only render | :419-444 | `ChatsTest.php:1721, :1911`; `ConversationResultsTest.php:21` |
| Refresh events rerun the search at the current depth | :474-480 | |
| Whitespace-only means no search; otherwise the needle is used **untrimmed** | :343, :554, :580 | no test found by grep |

## Matching

| Behaviour | Where | Tests |
|---|---|---|
| Uses `withDeleted`: chats the viewer deleted are searchable | :556; `Conversation.php:938-951` | `ChatsTest.php:1836` |
| Does not apply `withoutBlanks`: chats with no visible message can appear | :343-347 | no test found by grep |
| Matches any other participant (private and group) on panel searchable attributes | :557-563 | `ChatsTest.php:1775` |
| Self chat matches the viewer's own attributes | :565-575 | `ChatsTest.php:1802`; `ListQueryTest.php:70` |
| Groups also match `name` and `description` | :577-583 | `SearchCaseTest.php:40` |
| Literal substring; `%`, `_` escaped; SQLite folds Unicode case, others follow collation | `Support/Like.php:30-66` | `SearchCaseTest.php:12-30`; `ListQueryTest.php:70` |
| Missing columns are skipped per morph table; listing cached per search only | `ParticipantSearch.php:24-41` | `ListQueryTest.php:87` |
| Message bodies are not searched | :551-585 | |
| Panel modifier and custom order apply to results | :349 | `ListQueryTest.php:37` |

## Defects and costs (from reading the code)

1. **Empty field set matches everyone.** If none of the configured attributes exists on a participant's table, or the list is `[]`, the nested `where` at `ParticipantSearch.php:31-41` adds nothing and Laravel drops it, so every peer of that type matches any term. With the default `['name']` this hits a participant model without a `name` column. Confirmed by code path (`Query/Builder.php:2178` adds a nested group only if it has wheres), not reproduced; no test found by grep (`ListQueryTest.php:87` always has a present field).
2. **Full-table morph discovery per search.** The peer branch uses `whereHas('participantable')` (:562), which Laravel turns into `hasMorph('*')`: a `select distinct participantable_type` over all participants with no scopes (`QueriesRelationships.php:57-59, :277-281`). Confirmed by code path; cost not measured. The self branch avoids it (:572).
3. One schema column listing per participant table per search (`ParticipantSearch.php:29`).
4. The `withDeleted` closure is redundant beside the membership filter: it admits any conversation the viewer belongs to (`Conversation.php:947-950`).
5. Leading-wildcard `LIKE` cannot use an ordinary index.

Earlier audit: `docs/audit/phase-06/18-search-queries.md` records query counts and leaves language-aware search to Phase 20. Those figures were not re-measured here.
