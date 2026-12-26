#!/bin/bash
# Message visibility measurements. Run from the repository root:
#   bash docs/audit/phase-01/evidence/bench/visibility/run.sh /empty/work/dir
# Copies these files to tests/Bench/ (removed on exit), seeds SQLite files in the
# work directory and writes plans and timings there. Nothing else is touched.
set -eu
here=$(cd "$(dirname "$0")" && pwd)
work=$(cd "$1" && pwd)
mkdir tests/Bench
trap 'rm -rf tests/Bench' EXIT
cp "$here"/*.php tests/Bench/

for n in 20000 200000; do
    : > "$work/bench-$n.sqlite"
    BENCH_DB="$work/bench-$n.sqlite" BENCH_MESSAGES=$n php vendor/bin/pest tests/Bench/SeedTest.php
    cp "$work/bench-$n.sqlite" "$work/bench-$n-analyzed.sqlite"
    php -r '(new PDO("sqlite:".$argv[1]))->exec("ANALYZE");' "$work/bench-$n-analyzed.sqlite"

    for db in "bench-$n" "bench-$n-analyzed"; do
        export BENCH_DB="$work/$db.sqlite" BENCH_REUSE=1
        BENCH_OUT="$work/$db.json" BENCH_PLANS=1 php vendor/bin/pest tests/Bench/PlanTest.php > "$work/$db.log" 2>&1
        php vendor/bin/pest tests/Bench/LastMessageTest.php 2>&1 | tee "$work/$db-last-message.log"
        php vendor/bin/pest tests/Bench/AfterTest.php 2>&1 | tee "$work/$db-list.log"
        unset BENCH_DB BENCH_REUSE
    done
done

php "$here/unread.php" "$work/bench-200000.log" "$work/bench-200000.sqlite"
