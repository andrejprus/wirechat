# 05 · Custom query modifier and ordering: behaviour inventory

Contract: `Panel::modifyConversationsQuery(Closure)` (`app/Panel/Concerns/HasConversationsQuery.php:13-46`). The closure receives the builder and the viewer; a non-builder return is ignored (:43).

| # | Behaviour | Where | Covered by | Status |
|---|---|---|---|---|
| 1 | Runs after membership, type and deleted/blank or search conditions | `Chats.php:335-349` | `ChatsTest.php:159`, `tests/Unit/PanelTest.php:240` | code |
| 2 | Any entry in `orders` marks the list as custom-ordered | :350 | `ListStateTest.php:150` | code |
| 3 | `updated_at, created_at, id` are appended as tie-breakers | :353-356 | `ListStateTest.php:150` | code |
| 4 | Custom order pages with `whereNotIn(loaded ids)` instead of the time cursor; bindings grow with depth | :360-361 | `ListStateTest.php:150` | code |
| 5 | Refresh refetches `depth` rows from the top, so rows can move across pages | :332, :474-480 | `ListStateTest.php:150`, `ChatsTest.php:1880` | code |
| 6 | Joins, selects, eager loads, `afterQuery` and host casts work in discovery (Eloquent `get`) | :379-385 | `Database/ListQueryTest.php:37` | code |
| 7 | Rendered models come from a **fresh** query without the modifier: its selected columns, eager loads, `withCount` and `afterQuery` results are absent from rows and published views | :287-309 | no test found by grep (`ListQueryTest.php:37` asserts ids and discovery rows) | confirmed by code path |
| 8 | Modifier filters are not rechecked on later renders | :287-289 | no test found by grep | confirmed by code path |
| 9 | The builder is passed ungrouped: a top-level `orWhere` can escape the membership and type conditions, and binds loosely with the later cursor. The recheck at :289 hides foreign rows, but their ids enter `conversationIds` and consume page slots | :349, :363 | no test found by grep | inferred; host error |
| 10 | If `chatDeleted` empties `conversationIds`, a custom-ordered list takes the `elseif` and applies the time cursor, which does not describe that order; rows newer than the cursor are skipped | :360-362, :501-512 | no test found by grep | inferred |
| 11 | Joins that duplicate a conversation: ids are de-duplicated (:394) but the page can be short | :391-397 | no test found by grep | inferred |
| 12 | A host offset is kept; a host limit is replaced by `take` | :379-380 | no test found by grep | inferred |

Default order: the cursor is the three-column tuple of the last **discovered** row (:400-405), tested through ties and moved rows (`ListQueryTest.php:17`, `ChatsTest.php:1552`, `:1586`). The Eloquent path stringifies dates (:402-403), dropping fractions of a second; this matters only for hosts with higher-precision columns (inferred).

Constraint for refactoring: any move to incremental updates or bounded windows must keep 2-6 as observable behaviour, or state the change. Open decisions for the caller: 7 (should rows carry the modifier's projection and eager loads?) and 8 (should modifier filters be rechecked on each render?).
