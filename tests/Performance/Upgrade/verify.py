"""Reconcile generated upgrade evidence against the actual migration tree."""

import json
from pathlib import Path
import re
import sys

sys.dont_write_bytecode = True
from run import APPLICATION, LEGACY, MODES, PACKAGE, REACTIONS, REFERENCE, ROOT, check, source_digest


def verify(report):
    check(report["legacy_reference"] == LEGACY, "Historical package reference mismatch")
    check(report["package"] == PACKAGE and report["application"] == APPLICATION, "Unexpected migration list")
    check(report["source_sha256"] == source_digest(), "Stale migration, dependency or harness evidence")
    cases = report["cases"]
    check(set(cases) == set(MODES), "Missing or unexpected fixture")
    fresh = cases["published"]["after"]
    tables = [name.split("_create_wirechat_")[1][:-6] for name in PACKAGE if "_create_wirechat_" in name]
    check(fresh["tables"] == fresh["primary"] == len(tables)
          and [fresh[k] for k in ("columns", "references", "unique", "indexes")] == [122, 7, 4, 43],
          "Unexpected Phase 07 package catalog")
    reference = cases["after-000003"]["before"]
    check(all(fresh[k] == reference[k] > 0 for k in ("columns", "references", "unique"))
          and fresh["indexes"] == reference["indexes"] + 2, "Unexpected change to the original schema")

    for name, case in cases.items():
        root = name.startswith("root")
        legacy = name.startswith("v060")
        custom = name == "v060-custom"
        populated = name not in ("v060-empty", "published", "installer", "root")
        before, after = case["before"], case["after"]
        expected = REACTIONS if legacy else {
            "after-000001": REACTIONS + 1, "after-000002": REACTIONS + 2, "after-000003": REFERENCE,
            "root-upgrade": REFERENCE,
        }.get(name, len(PACKAGE))

        def require(condition, reason):
            check(condition, f"{name}: {reason}")

        app = len(APPLICATION) if root else 0
        require(before["ledger"] == expected + app and after["ledger"] == len(PACKAGE) + app,
                "Incorrect migration counts")
        require(case["applied"] == PACKAGE[expected:], "Incorrect migration order")
        for stage in (before, after, case["post_write"]):
            require(stage["integrity"] == "ok" and stage["foreign_key_violations"] == 0,
                    "Database integrity failure")
        require(after == case["post_write"], "Schema changed during smoke test or reapplication")
        require(case["marked_after"] == (7 if custom else 2 if name == "after-000003" else 9),
                "Package claimed a host index or did not mark a new index")
        if legacy:
            require(before["tables"] == before["primary"] == REACTIONS
                    and before["indexes"] == (36 if custom else 33) and case["marked_before"] == 0,
                    "Wrong historical catalog")
        require(case["conversation_key_type"] == ("string" if name == "v060-uuid" else "int"),
                "Unexpected conversation key")
        if not custom and name != "v060-uuid":
            require(after["shape"] == fresh["shape"], "Fresh and upgraded catalog diverged")
        if root:
            require(case["host_tables"] == ["admins", "migrations", "password_reset_tokens", "users"],
                    "Application migration missing")
        else:
            require(case["host_tables"] == (["consumers", "migrations"] if populated else ["migrations"]),
                    "Unexpected application tables")
            published = case["preserved_files"]
            require(published["migrations"] == (REACTIONS if legacy else len(PACKAGE)),
                    "Published files missing")
            if legacy or name == "installer":
                require(published["config"] == 1, "Published configuration missing")
            if len(PACKAGE) > REFERENCE:
                rollback = case["rollback"]
                require(rollback["ledger"] == REFERENCE and rollback["integrity"] == "ok"
                        and not rollback["foreign_key_violations"], "Unsafe Phase 07 rollback")
                removed = 1 if custom else 2
                require(after["indexes"] - rollback["indexes"] == removed
                        and case["marked_after"] - case["marked_rollback"] == removed,
                        "Unexpected ownership or rollback count")
                if name == "after-000003":
                    require(case["marked_before"] == case["marked_rollback"] == 0
                            and rollback == before, "Historical indexes changed")
                if custom:
                    require(after["indexes"] == fresh["indexes"] + 1, "Duplicate equivalent lookup")
                elif name != "v060-uuid":
                    require(rollback == reference, "Rollback left the wrong schema")
        require(set(case["preserved"]) == {"keys", "data", "ddl"}
                and all(re.fullmatch("[0-9a-f]{64}", x) for x in case["preserved"].values()),
                "Missing ordered comparisons")
        if populated:
            seed = case["seed"]
            rows = case["original_rows"]
            require(set(rows) == set(tables) - ({"message_reactions"} if legacy else set())
                    and min(rows.values()) > 0, "Unpopulated source table")
            require(rows["messages"] == 38 and rows["conversations"] == 7 and rows["participants"] == 15,
                    "Incomplete history")
            require(legacy or rows["message_reactions"] == 1, "No existing reaction in the index upgrade")
            require(seed["people"] == 8 and all(seed[k] > 0 for k in ("read", "cleared", "deleted", "soft_deleted"))
                    and len(set(seed["requests"])) == 2, "Missing state boundaries")
            logical = case["logical_before"]
            require(logical == case["logical_after"] and logical["attachment_accessible"]
                    and logical["users"] == seed["people"] and logical["chat_memberships"] == 15
                    and logical["total_unread"] == 24 and all(
                        re.fullmatch("[0-9a-f]{64}", logical[k])
                        for k in ("visible_ids_sha256", "unread_sha256", "decoded_bodies_sha256")
                    ), "Visibility, unread, decoded bodies or file mismatch")
        if custom:
            require(case["prefix"] == "tenant_" and published["custom_migration"] == PACKAGE[0] + ".php"
                    and case["host_indexes_after_rollback"] == case["host_indexes"] == ["host_active", "host_authors", "host_reference"]
                    and after["unique"] == fresh["unique"] + 1 and after["columns"] == fresh["columns"] + 1,
                    "Consumer schema or published customization lost")
        smoke = case["smoke"]
        require(smoke["new_group_visible"] and smoke["message_visible"] and smoke["unread"] == 1
                and smoke["panel"] == ("chats" if name == "installer" else "test"), "Post-migration ORM failure")
        if name == "v060-views":
            require(published["views"] > 0 and smoke["published_chat_view"] and smoke["rendered"],
                    "Historical chat view not used")
    historical = cases["v060-populated"]
    check(historical["old_code_on_upgraded_schema"]
          and historical["feature_rollback"] == {"reaction_rows_before": 1, "reaction_rows_reinstalled": 0},
          "Unexpected feature rollback")


if __name__ == "__main__":
    path = Path(sys.argv[1]) if len(sys.argv) > 1 else ROOT / "docs/audit/phase-07/upgrade.json"
    verify(json.loads(path.read_text()))
    print(f"upgrade evidence verified ({len(MODES)} cases)")
