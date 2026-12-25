# Livewire work: progress

Start here. AUDIT.md (components), DEPENDENCIES.md (events), PLAN.md (stages), FEATURE_MATRIX.md (Livewire 4 features) and PERFORMANCE.md (measurements) are the background. Verify a claim against the code before acting on it.

## Done

| Commit | Change | Regression test |
|---|---|---|
| `3af9183` | Livewire 4.4.13 or newer required (before this work) | |
| `d293225` | `makeAdmin` and `dismissAdmin` set a role instead of toggling it | Info/MembersTest |
| `be14d2d` | Both drawers drop unregistered `panel` arguments, like the modal | Security/DrawerPanelTest |
| `14ccf01` | Group info recounts members on every later render | Chat/Group/InfoTest |
| `8cf2c56` | Chat list keeps its loaded depth on `refresh`, `refresh-chats` and notifications | ChatsTest |
| `3d0c388` | Saving the group name no longer saves the description | Chat/Group/InfoTest |
| `59a3c52` | No query growth: member paging, add members / send invite / new group search, banned list | QueryCountTest |
| `fd5918f` | The batched lookups group ids by morph type (`Support\MorphPairs`), so more than 1000 results do not exceed SQLite's expression limit. Also covers the older contact lookup with message requests on | QueryCountTest |

Behaviour to know about:

- `WirechatSettingsManager::forMany()` is new. A subclass of the manager is still asked per owner through `for()`.
- Search results check membership against a copy of the conversation that holds only the results' participants, so a user model's own `belongsToConversation()` still runs.
- The `refresh` event is now handled by `Chats::refreshLoadedChats()`, which calls `hardRefresh()`, so a subclass override of the latter still runs.
- Published copies of `chat/group/info.blade.php` keep the old save button until republished.

## Code review fixes (`.unlazy/REVIEW.md`)

Behaviour changes are in `CHANGELOG.md`. Tests: `tests/Feature/ReviewFixesTest.php` unless named.

| Commit | Finding |
|---|---|
| `e69e096` | H1: typed text that looks like an encrypted body is not decrypted (Unit/Models/MessageModelTest) |
| `3fbaee3` | H2: "delete for me" keeps a pending request (MessageRequestFirstContactTest) |
| `65ffdcf`, `2dfeb78` | H3, R1-R5, R7: parallel writes take turns (`Support\WriteTransaction`, Security/ConcurrentWritesTest) |
| `81b4704`, `5110153` | "Database is locked" shows a toast in the group dialogs |
| `b951982`, `5ca591c`, `8424139`, `4bcc6c2`, `14ec25a` | M1-M5 |
| `c473df3`, `dee994b`, `33fb85b`, `5f24943`, `3a01665` | M3 follow-up (read marking), M6-M9 |
| `b2f23c2`, `89001e2` | Low list (non-ASCII case-insensitive search is not fixed) |

Known limits:

- Attachment files are removed as soon as their row is deleted. If the surrounding transaction finally rolls back, the row stays without its file.
- The "busy" toast covers `Chat\Group\*` components only, and not their authorization on hydrate. Accepting or dismissing a message request and the new chat and new group dialogs can still answer 500 if the database stays locked through the retries.
- `createChatAction="true"` on the chat list component still shows the button on a panel without `createChatAction()`; the dialog answers 403.
- `Chat::finalizeConversationState()` stays public: it only touches the caller's own read state, as opening the chat does.
- PHPStan can run out of its 256M limit with a cold result cache; `--memory-limit=1G` passes.

## Other toggle-style actions, checked and left as they are

| Action | Why |
|---|---|
| Settings toggles (notifications, groups can add me, read receipts) | The new value is the opposite of what this dialog shows, not of what is stored, so a stale dialog still does what its switch says. A double click toggles twice. |
| `toggleMember` (new group, add members, send invite) | Selection held by the dialog; nothing stored |
| `reactToMessage` | One button adds and removes by design. It compares with the stored reaction, so a tab that missed a reaction of the same user removes it on click. |

## Remaining (PLAN.md stages)

| Stage | Open rows |
|---|---|
| 1. Defects | Description saved twice (blur, then the check button). Needs a browser check. |
| 2. Redundant requests and renders | All rows: skip render on ignored Echo events, targeted `refresh` from group info, `refresh` to self in `blockMember`, double `refreshGroupInfo`, web push double refresh, `.live` on the invite link name. |
| 3. Query growth | Cap on rendered search results (changes what hosts see; decide with the owner). |
| 4. Payload | 4a compression and `encrypt()` per message; 4b island for the message list (needs a browser gate). |
| 5. Loading and error states | All rows, including untranslated abort messages and the page title. |
| 6. Live updates | 6.0 foundation and all blocks. Until then the member count, lists, permissions and group details of other users stay stale until a render. |
| 7. Clean-up | All rows. |

Also open, from FEATURE_MATRIX.md: persistent middleware, CSP support and the upload size ceiling need a decision.

Nothing above was verified in a browser.
