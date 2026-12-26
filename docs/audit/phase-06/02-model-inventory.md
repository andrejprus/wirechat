# 02 · Models, configuration and lifecycle

[models.json](models.json) was produced by exercising each concrete model on Testbench. The two local application accounts are included to exercise polymorphic resolution. Eleven package tables are distinct from the host schema. The table shows the default key mode.

| Class | Table | Key | Relations | Local scopes | Model events | Global scopes |
| --- | --- | --- | --- | --- | --- | --- |
| Admin | `admins` | int auto | 2 | 0 | — | — |
| User | `users` | int auto | 2 | 0 | deleted | — |
| Action | `wirechat_actions` | int auto | 2 | 2 | — | — |
| Attachment | `wirechat_attachments` | int auto | 1 | 0 | created, deleted | — |
| Conversation | `wirechat_conversations` | int auto | 9 | 8 | created, deleting, deleted | — |
| Group | `wirechat_groups` | int auto | 5 | 0 | updated, deleted | — |
| Invite | `wirechat_invites` | int auto | 2 | 3 | created, updated | — |
| JoinRequest | `wirechat_join_requests` | int auto | 4 | 4 | created, updated | — |
| Message | `wirechat_messages` | int auto | 7 | 1 | saving, deleted | SoftDeletingScope, WithoutRemovedMessages |
| MessageReaction | `wirechat_message_reactions` | int auto | 2 | 0 | — | — |
| MessageRequest | `wirechat_message_requests` | int auto | 4 | 6 | — | — |
| Participant | `wirechat_participants` | int auto | 6 | 3 | created, updated, deleted | withoutExited, WithoutRemovedActionScope |
| Setting | `wirechat_settings` | int auto | 1 | 0 | — | — |

All models use the resolved Testbench connection here. `Conversation` also accepts a nonincrementing UUID under `uses_uuid_for_conversations`. This option concerns conversation keys and their children. It does not convert account morphs, message keys or action targets into arbitrary strings. There is no claim of general ULID support. The JSON includes traits, keys, timestamps, soft deletes, casts, getters and setters, serialized attributes, hidden columns, hooks, eager loads, builder and collection types. Model and table overrides continue through the Wirechat service.

The constructors issued no SQL in the recorded profile. URL, size and extension formatting on an existing attachment work from metadata. Group cover URLs need the cover relation. Message sender attributes traverse participant and account relations. Encryption and typed metadata remain model concerns. The graph must be prepared before rendering or serializing these fields. No value cache was added for mutable metadata or URLs. A null factory for an existing factory trait indicates that the default factory could not be resolved by this fixture, including Invite and JoinRequest. Tests create those records through domain operations.

[Phase 06 contents](README.md)
