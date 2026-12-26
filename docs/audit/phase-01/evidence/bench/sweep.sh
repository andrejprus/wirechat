#!/bin/sh
# Audit evidence: runs the window sweep, one PHP process per cell, from the root of a disposable clone.
#   sh tests/Bench/sweep.sh <results.jsonl>
OUT="$1"
for c in chat chats; do
    for n in 10 50 100 250 500 1000; do
        BENCH_COMPONENT=$c BENCH_N=$n BENCH_OUT="$OUT" vendor/bin/pest tests/Bench/SweepTest.php >/dev/null 2>&1 || echo "FAILED $c $n"
    done
done
for n in 50 250; do
    BENCH_COMPONENT=chat BENCH_N=$n BENCH_PER_DAY=4 BENCH_OUT="$OUT" vendor/bin/pest tests/Bench/SweepTest.php >/dev/null 2>&1 || echo "FAILED chat $n per-day 4"
done
