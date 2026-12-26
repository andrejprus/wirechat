# 22 · Settings ownership

`wirechat_settings_owner_type_owner_id_index` and `wirechat_settings_owner_type_owner_id_unique` have the same two ordered key parts. The latter is the uniqueness guarantee. In the inspected package definitions both are full ascending keys, without an expression, alternate collation, filter, included column or prefix length. No FK depends on the shorter tree. See the [complete inventory](indexes-after.json).

SQLite chose the unique path for the equality lookup in the [XXL plan](query-plans-after.json). Reading one owner from 100,000 rows took 0.01375 ms before and 0.01313 ms after the group migration. On this fixture each owner index occupied 3,133,440 bytes, as measured by transactional page deltas. The potential saving is one of those trees. [Scale evidence](scale-integrated.json) records the exact allocation.

**Decision — retain both for this release.** Earlier published definitions are editable. A matching name and ordered columns do not prove package ownership on an installed database. Removing one now could drop a host replacement, and an unconditional reverse migration could add a key the host never had. The ordinary key is the strongest candidate for a future clean-install revision with an explicit opt-in upgrade path.

A host considering that change should inspect native definitions, uniqueness, dependencies and usage on representative reads and writes. Verify owner lookups, conflict behavior and rollback with both model aliases and custom settings tables. Preserve the unique path and any user-owned modifications. This release adds no settings DDL.
