# 05 · Primary keys and ordering

Each model in [tables.json](tables.json) has a single `id` key. SQLite reports an integer primary key and autoincrement for every model in the numeric configuration. InnoDB reports unsigned bigint and PostgreSQL bigint with a sequence. Each engine has a different range and allocation strategy. Do not rely on gapless values, particularly after transaction retries or imports.

[HasDynamicIds](../../../app/Models/Concerns/HasDynamicIds.php) switches only the conversation between integer/incrementing and string/non-incrementing. The latter uses UUIDv7 for new models and accepts UUIDs for binding. There is no global ULID mode. [The UUID probe](24-uuid-compatibility.md) checks the referenced columns, routing and hydration separately. User model keys and the numeric participant row key have different contracts.

## Order is a query property

* Messages use `created_at DESC, id DESC` for newest and the inverse order for forward windows. A later import can have a larger id and an earlier creation time.
* Conversation lists use `updated_at DESC, created_at DESC, id DESC`. The final key disambiguates ties even for string keys. The timestamp is still the source of recency.
* Pending join requests now order by `created_at DESC, id DESC`. The stable tie is essential as a new plan may otherwise return equal timestamps in either order.

The correlated presentation path selects a message ID. The fallback one-of-many aggregates apply to the numeric message ID and message timestamp. They never calculate the maximum UUID conversation key. [PostgreSQL aggregate types](https://www.postgresql.org/docs/17/functions-aggregate.html) and [Laravel one-of-many relationships](https://laravel.com/docs/13.x/eloquent-relationships#has-one-of-many) explain why changing that distinction needs a dedicated design. See [message windows](13-message-indexes.md) for executable checks.
