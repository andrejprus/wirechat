# 13 · Unread messages and partial relations

The reader needs a current, scoped membership, including their morph type. Start at the active marker. Null means never read. A message exactly at the marker is read. Exclude one's own messages through the participant relation and apply normal message visibility, including soft deletion, viewer removal, clear/delete boundaries and current request visibility. A pending recipient may see a thread without an active marker. That alone does not grant unread counts. A self chat with only the viewer's messages contributes zero.

`unreadMessages()` returns the visible collection and `getUnreadCountFor()` counts in SQL. Both call `UnreadMessages::inConversation`. They fetch a fresh scoped marker even when `participants` is loaded. On the built-in models that can cost one additional scalar query when the caller supplied a complete membership. It prevents historical or stale memberships from answering a current question. Host resolution runs on an instance without the constrained participants relation. A missing participant yields zero or an empty collection. No complete chat history is loaded for a scalar.

In the primary comparison the two list scopes and the cross-conversation total share the scoped marker join. A later change in the shared checkout branched on null versus dated markers for the built-in list. See the [subsequent cross-driver checks](30-database-compatibility.md). Custom aliases are additive. `unread_messages_count` gives an integer count. `has_unread_messages` returns 1 or null via the newest-first bounded select. Disabling indicators skips both projections and avoids missing-attribute access under strict mode. On 50 conversations each aggregate mode is one query with 50 conversations and zero messages hydrated. The list reads the selected fields directly. `Conversation::readBy` retains its distinct comparison to the conversation update time. `Message::readBy` still answers whether the conversation is fully read. Its built-in path now uses existence, with a fallback for host count overrides.

## Reproductions

* 100 messages, marker at 40, with empty, old, recent, full or unloaded messages give IDs 41–100. Omitting the reader or marker from `participants` previously gave 0 or 100. All paths return 60. The test also checks overlapping account keys, custom aggregate aliases, soft deletion and same-second markers.
* An exited reader in a historical collection with no authenticated viewer returned 60. The current result is 0. Another instance advancing the marker to 80 leaves 20 instead of the stale 60. Removing membership leaves 0. The viewer-specific global scope remains tied to the authenticated context.
* Existing agreement tests cover personal deletion, clearing, leaving authors, nonmembers and multiple conversations. The engine checks exercise the before/after read transition using a retained instance.

## SQL time at 100,000 messages in ms

| Unread | List indicator before | List indicator after | Count for boolean | Exists for boolean |
| --- | --- | --- | --- | --- |
| none | 11.27 | 5.31 | 0.67 | 0.38 |
| one | 8.67 | 0.12 | 0.41 | 0.51 |
| half | 3.84 | 0.1 | 107.48 | 0.5 |
| all | 0.21 | 0.14 | 218.15 | 0.49 |

The list columns are individual observations. The last two columns are medians of seven interleaved calls each on the same connection and marker. Both read two statements and hydrate zero models with the conversation supplied. Counting can be just as cheap near an empty tail. Existence short-circuits the larger unread ranges. The full [series](scaling.json) covers 10, 50, 100, 500, 1,000, 10,000 and 100,000 messages at four marker positions.

[Phase 06 contents](README.md)
