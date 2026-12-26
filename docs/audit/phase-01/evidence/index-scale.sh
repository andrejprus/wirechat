#!/bin/sh
# Audit evidence (Phase 01): runs IndexChoiceTest.php in a disposable clone at the
# baseline, then again with migration 000003 of b93676d, and writes
# metrics/index-scale.json.
# usage: WIRECHAT_ROOT=<disposable checkout with vendor> sh index-scale.sh <scratch dir>
set -eu
here=$(cd "$(dirname "$0")" && pwd)
root=${WIRECHAT_ROOT:?set WIRECHAT_ROOT to a disposable checkout}
scratch=$1
migration=database/migrations/2026_12_25_000003_add_wirechat_lookup_indexes.php
# The script adds and removes files in the checkout: never one that has the migration or tests/Audit.
[ ! -e "$root/$migration" ] && [ ! -e "$root/tests/Audit" ] || { echo "not a disposable baseline checkout" >&2; exit 1; }
mkdir -p "$root/tests/Audit" "$scratch/base" "$scratch/indexed"
cp "$here/IndexChoiceTest.php" "$here/QueryAuditCase.php" "$root/tests/Audit/"
# The test writes its JSON before teardown. The teardown rolls every migration back
# with 200 000 rows in place and runs for many minutes, so it is stopped.
run() {
    rm -f "$1/index-choice.json"
    (cd "$root" && AUDIT_OUT="$1" exec php vendor/bin/pest tests/Audit/IndexChoiceTest.php) &
    pid=$!
    while kill -0 "$pid" 2>/dev/null && [ ! -s "$1/index-choice.json" ]; do sleep 1; done
    sleep 2
    kill "$pid" 2>/dev/null || true
    wait "$pid" 2>/dev/null || true
    [ -s "$1/index-choice.json" ]
}
run "$scratch/base"
git -C "$root" show "b93676d:$migration" > "$root/$migration"
run "$scratch/indexed"
rm -rf "$root/$migration" "$root/tests/Audit"
php -r '
[, $base, $indexed, $out] = $argv;
$a = json_decode(file_get_contents($base), true);
$b = json_decode(file_get_contents($indexed), true);
$results = [
    ["run" => "baseline b7e36f4", "messages" => 200000,
        "plan_existing_indexes" => $a["existing_indexes"],
        "plan_composite_added" => $a["composite_added_type_index_kept"],
        "delete_participant_ms_median_of_5" => $a["delete_participant_ms_200k_messages"]["no_index"],
        "delete_participant_ms_with_test_added_index" => $a["delete_participant_ms_200k_messages"]["with_participant_id_index"]],
    ["run" => "baseline plus migration 000003 of b93676d", "messages" => 200000,
        "plan_after_migration" => $b["existing_indexes"],
        "delete_participant_ms_median_of_5" => $b["delete_participant_ms_200k_messages"]["no_index"],
        "delete_participant_ms_with_a_duplicate_test_index" => $b["delete_participant_ms_200k_messages"]["with_participant_id_index"]],
];
file_put_contents($out, json_encode([
    "status" => "MEASURED",
    "results" => $results,
    "reproduce" => ["evidence/index-scale.sh", "evidence/IndexChoiceTest.php", "evidence/QueryAuditCase.php"],
    "limitations" => [
        "In-memory SQLite, no ANALYZE, timings on a loaded machine; 200,000 messages (the size of the script, not reduced).",
        "The test names its first delete timing no_index; in the second run the index of migration 000003 already exists then.",
        "The test process was stopped after it wrote its result: its teardown (rollback of all migrations with 200,000 messages) did not finish within 12 minutes. Cause not profiled.",
        "Each delete is rolled back; only the participant who wrote nothing is deleted.",
    ],
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
' "$scratch/base/index-choice.json" "$scratch/indexed/index-choice.json" "$here/../metrics/index-scale.json"
