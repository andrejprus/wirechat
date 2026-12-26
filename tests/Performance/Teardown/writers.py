"""Repeat the PHP file-backed writer fixture, reporting counts and per-run distributions."""

import json
import math
import os
import statistics
import subprocess
import sys
from pathlib import Path

PROBE = Path(__file__).with_suffix('.php')


def distribution(values):
    """Median, nearest-rank p95 and maximum for a single run, in ms."""
    if not values:
        return None
    data = sorted(values)
    return {
        'p50': round(statistics.median(data), 3),
        'p95': round(data[math.ceil(0.95 * len(data)) - 1], 3),
        'max': round(data[-1], 3),
    }


def stage_timings(events):
    # Starting at the first worker's call avoids timing process startup or seeding.
    elapsed = (max(e[3] for e in events) - min(e[2] for e in events)) / 1e9
    status = [e[1] for e in events]
    return {
        'attempted': len(events),
        'completed': status.count('ok'),
        'refused': status.count('full'),
        'busy': status.count('busy'),
        'retries': sum(max(e[4] - 1, 0) for e in events),
        'completed_per_s': round(status.count('ok') / elapsed, 2),
        'wall_ms': distribution([(e[3] - e[2]) / 1e6 for e in events]),
        'reservation_sql_ms': distribution([e[5] for e in events if e[5] is not None]),
    }


def trial(mode, workers):
    result = subprocess.run(
        ['php', str(PROBE), mode, str(workers)], check=True,
        env={'APP_ENV': 'testing', 'PATH': os.environ['PATH']},
        timeout=150, stdout=subprocess.PIPE,
    )
    row = json.loads(result.stdout)
    samples = row.pop('samples')
    if len(samples) != workers or any(s['pragmas'] != row['pragmas'] for s in samples):
        raise ValueError('Worker config mismatch')
    timeline = [event for sample in samples for event in sample['operations']]
    migrations = [e for e in timeline if e[0] == 'migrate']
    if len(migrations) != 1:
        raise ValueError('Need a single migrator')
    _, _, start, end, _, _ = migrations[0]
    row['writes_overlapping_migrator'] = sum(
        1 for stage, _, begin, stop, *_ in timeline if stage == 'building' and begin < end and start < stop
    )
    row['index_ddl_ms'] = samples[0]['ddl']
    row['stages'] = {
        name: stage_timings([e for e in timeline if e[0] == name])
        for name in dict.fromkeys(e[0] for e in timeline)
    }
    return row


def measure():
    report = {'repetitions': 3, 'runs': []}
    for repeat in range(3):
        for workers in (2, 4, 8):
            modes = ('wal', 'delete') if repeat % 2 else ('delete', 'wal')
            for mode in modes:
                print(f'Run {repeat + 1}, {workers} processes, {mode}', file=sys.stderr, flush=True)
                row = trial(mode, workers)
                for key in ('sqlite', 'php', 'laravel', 'history', 'sends', 'migrations'):
                    value = row.pop(key)
                    if report.setdefault(key, value) != value:
                        raise ValueError('Fixture changed between runs')
                report['runs'].append(row)
    return report


if __name__ == '__main__':
    print(json.dumps(measure(), indent=2))
