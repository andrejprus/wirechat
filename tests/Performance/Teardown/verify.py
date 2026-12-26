"""Reconcile saved timing evidence and repeat small live controls in isolated PHP processes."""

import json
import os
import statistics
import subprocess
import sys
from collections import Counter
from pathlib import Path

sys.dont_write_bytecode = True
from writers import trial

HERE = Path(__file__).resolve().parent
AUDIT = HERE.parents[2] / 'docs/audit/phase-07'
SIZES = (100, 1000, 10000, 50000, 100000, 200000)


def verify_drop(run, treated):
    assert run['integrity'] == 'ok' and run['remaining_tables'] == ['migrations']
    assert run['fk'] == run['fk_at_drop'] == 1
    assert run['transaction_rollback_ms'] >= 0 and run['total_ms'] > 0 and run['cpu_ms'] > 0
    assert run['transaction_level_at_drop'] == int(treated)
    plan = run['drop_plan']
    assert any('SEARCH' in node and 'reply_id=' in node for node in plan) == treated
    if not treated:
        assert sum('SCAN' in node for node in plan) >= 2


def verify_rollback(report):
    sql = report['ddl_sql']
    before = report['before']
    after = report['after']
    assert [r['messages'] for r in before] == list(SIZES)
    assert Counter((r['messages'], r['reply_count']) for r in after) == Counter(
        [(size, 0) for size in SIZES] * 3 + [(200000, 20000)] * 3
    )
    for runs, treated in [(before, False), (after, True)]:
        for run in runs:
            verify_drop(run, treated)
            assert run['analyze'] == (run['reply_count'] > 0)
            assert len(run['down_ms']) == 13 and list(run['down_ms']) == list(before[0]['down_ms'])
            trace = {sql[k]: elapsed for k, elapsed in run['ddl'].items()}
            assert run['drop_ms'] == trace['drop table if exists "wirechat_messages"']
            assert all(elapsed >= 0 for elapsed in trace.values())
            assert sum(stmt.startswith('drop index') for stmt in trace) == 7
            assert not any('foreign_keys =' in stmt for stmt in trace)
            builds = [t for stmt, t in trace.items() if stmt.startswith('create index') and 'where reply_id is not null' in stmt]
            assert builds == ([run['build_ms']] if treated else [])
    for summary in report['after_medians']:
        rows = [r for r in after if r['messages'] == summary['messages'] and r['reply_count'] == summary['replies']]
        for key in ('total_ms', 'drop_ms', 'build_ms', 'cpu_ms'):
            assert summary[key] == statistics.median(r[key] for r in rows)
    assert len(report['after_medians']) == 7
    large = before[-1]
    assert large['drop_ms'] > 0.95 * large['total_ms']
    assert large['cpu_ms'] > max(r['cpu_ms'] for r in after if r['messages'] == 200000)

    assert [r['messages'] for r in report['current_analyzed']] == [1000, 200000]
    for run in report['current_analyzed']:
        verify_drop(run, True)
        assert run['analyze'] and run['reply_count'] == 0
        assert len(run['down_ms']) == 14 and list(run['down_ms'])[1:] == list(before[0]['down_ms'])
        trace = {sql[k]: elapsed for k, elapsed in run['ddl'].items()}
        assert sum(stmt.startswith('drop index') for stmt in trace) == 9
        assert run['drop_ms'] == trace['drop table if exists "wirechat_messages"']
        assert [t for stmt, t in trace.items() if 'where reply_id is not null' in stmt] == [run['build_ms']]
        assert not any('foreign_keys =' in stmt for stmt in trace)

    controls = {(r['scenario'], r['messages']): r for r in report['controls']}
    assert all(r['integrity'] == 'ok' and r['fk'] == 1 for r in controls.values())
    for name in ('full', 'participant-index', 'reply-analyzed'):
        assert sum('SCAN' in node for node in controls[name, 10000]['drop_plan']) >= 2
    for name in ('partial-mixed', 'partial-analyzed', 'reply-index', 'reply-mixed'):
        assert any('SEARCH' in node and 'reply_id=' in node for node in controls[name, 200000]['drop_plan'])
    for steps in (2, 3):
        case = controls[f'step-{steps}', 200000]
        assert case['reapplied'] == steps and case['reactions_before'] == 1
        assert case['reactions_after_reinstall'] == (1 if steps == 2 else 0)

    assert {r['rows'] for r in report['framework']} == {1000, 200000}
    for run in report['framework']:
        assert run['teardown_ms'] >= run['callbacks_ms'] >= run['migrators_ms'] >= run['drop_ms']
        assert run['integrity'] == 'ok' and run['violations'] == run['migrations_left'] == 0
        assert run['foreign_keys'] == 1 and set(before[0]['down_ms']) <= set(run['down_ms'])
    assert [r['messages'] for r in report['bulk_transaction']] == list(SIZES)
    for run in report['bulk_transaction']:
        assert run['transaction_rollback_ms'] >= 0 and run['integrity'] == 'ok' and run['fk'] == 1
        assert run['migrations'] == 13
        assert run['remaining_messages'] == run['remaining_participants'] == run['remaining_conversations'] == 0
    assert {r['messages'] for r in report['release_only']} == {1000, 200000}
    for run in report['release_only']:
        assert run['collected'] == [True] * 4 and run['integrity'] == 'ok' and run['fk'] == 1


def verify_trial(row, history, past_members, sends):
    p, n = row['pragmas'], row['workers']
    assert p['foreign_keys'] == 1 and p['busy_timeout'] > 0 and p['synchronous'] > 0
    assert row['retry']['attempts'] == 2 and row['retry']['ms'] > 0
    assert row['index_ddl_ms'] and all(ms >= 0 for ms in row['index_ddl_ms'].values())
    assert {'trial_participants_active_idx', 'trial_join_requests_page_idx'} <= set(row['index_ddl_ms'])
    assert 0 <= row['writes_overlapping_index_ddl'] <= row['writes_overlapping_migrator'] <= sends * (n - 1)
    target = {'migrate': 1, 'building': sends * (n - 1), 'steady': sends * (n - 1), 'capacity': n,
              'send': sends * n, 'media': sends * n, 'remove': n, 'control': n}
    assert set(row['stages']) == set(target)
    for name, count in target.items():
        stage = row['stages'][name]
        assert stage['attempted'] == count
        assert stage['busy'] == (n - 1 if name == 'control' else 0)
        assert stage['refused'] == (n - 1 if name == 'capacity' else 0)
        assert stage['completed'] + stage['busy'] + stage['refused'] == count
        assert stage['wall_ms']['max'] >= stage['wall_ms']['p95'] >= stage['wall_ms']['p50'] >= 0
        assert stage['retries'] >= 0
        if name in ('capacity', 'media', 'remove', 'steady', 'building'):
            assert stage['reservation_sql_ms'] is not None
    tags = (4 * n - 2) * sends
    assert row['integrity'] == {
        'messages': history + tags, 'tags': tags, 'attachments': sends * n, 'linked_files': sends * n,
        'past_members': past_members, 'rejoin_requests': past_members,
        'read_markers': n, 'members': n + 1, 'remaining_participants': 1, 'remaining_messages': 0,
        'remaining_reactions': 0, 'control_writes': 1, 'pending_migrations': [], 'orphans': 0, 'sqlite': 'ok',
    }


def verify_writers(report):
    counts = Counter((r['pragmas']['journal_mode'], r['workers']) for r in report['runs'])
    assert counts == Counter({(m, n): 3 for m in ['delete', 'wal'] for n in [2, 4, 8]})
    assert report['repetitions'] == 3 and len(report['migrations']) == 14
    assert (report['history'], report['past_members'], report['sends']) == (50000, 20000, 12)
    assert sum(r['writes_overlapping_index_ddl'] for r in report['runs']) > 0
    for row in report['runs']:
        verify_trial(row, report['history'], report['past_members'], report['sends'])


def smoke():
    output = subprocess.run(
        ['php', str(HERE / 'series.php'), '100', '100:analyzed', '100:mixed', '100:transaction', '100:release'],
        check=True, stdout=subprocess.PIPE, stderr=subprocess.PIPE, timeout=30,
        env={'APP_ENV': 'testing', 'PATH': os.environ['PATH']},
    )
    empty, analyzed, mixed, rolled, released = map(json.loads, output.stdout.splitlines())
    verify_drop(empty, True)
    verify_drop(analyzed, True)
    assert analyzed['analyze'] and analyzed['reply_count'] == 0
    verify_drop(mixed, True)
    assert rolled['remaining_messages'] == 0 and rolled['integrity'] == 'ok'
    assert mixed['reply_count'] == 10 and all(released['collected'])
    live = trial('delete', 2)
    verify_trial(live, live['history'], live['past_members'], live['sends'])


if __name__ == '__main__':
    if not __debug__:
        raise RuntimeError('Assertions required')
    verify_rollback(json.loads((AUDIT / 'rollback-times.json').read_text()))
    verify_writers(json.loads((AUDIT / 'concurrency.json').read_text()))
    smoke()
    print('teardown and writer evidence verified')
