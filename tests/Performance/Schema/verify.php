<?php

use Symfony\Component\Process\Process;
use Wirechat\Wirechat\Tests\Performance\Schema\Fixture;

require dirname(__DIR__, 3).'/vendor/autoload.php';

function probe(string $script, string ...$arguments): array
{
    $process = new Process([PHP_BINARY, __DIR__.'/'.$script.'.php', ...$arguments]);
    $process->setTimeout(600)->mustRun();

    return json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
}

function evidence(string $name): array
{
    $path = dirname(__DIR__, 3).'/docs/audit/phase-07/metrics/'.$name.'.json';

    return json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
}

function verifySchema(): void
{
    $data = evidence('schema');
    foreach (['sqlite', 'mysql', 'mariadb', 'pgsql'] as $engine) {
        foreach (['integer', 'uuid'] as $variant) {
            $run = $data[$engine][$variant];
            Fixture::check($run['engine'] === $engine && $run['uuid'] === ($variant === 'uuid'), 'Wrong variant');
            Fixture::check($run['rolled_back'] === 13 && $run['reinstalled'], 'Round trip failed');
            Fixture::check(count($run['tables']) === 11 && count($run['foreign_keys']) === 7, 'Table or key count');
            Fixture::check(array_sum(array_map('count', array_column($run['tables'], 'columns'))) === 122, 'Column count');
            Fixture::check(array_sum(array_map('count', array_column($run['tables'], 'indexes'))) === 41, 'Index count');
            Fixture::check(array_sum(array_map('count', array_column($run['tables'], 'unique'))) === 4, 'Unique index count');
            $missing = in_array($engine, ['sqlite', 'pgsql'], true) ? [3, 2, 0] : [0, 0, 0];
            Fixture::check(array_values(array_map('count', $run['unindexed_by_stage'])) === $missing, 'Index coverage by migration');
            foreach ($run['foreign_keys'] as $child => $key) {
                [$table, $column] = explode('.', $child);
                $indexes = $run['tables'][$table]['indexes'];
                Fixture::check(array_any($key['leading_indexes'], fn ($name) => $indexes[$name][0] === $column), $child);
            }
            $ids = $run['identity'];
            Fixture::check($ids['conversation_round_trip'] && $ids['fk_actions_checked'] && $ids['group_after_parent_delete'] && count($ids['morphs']) === 13, 'Identity probe');
            foreach ($ids['morphs'] as $field => $outcome) {
                Fixture::check(match ($engine) {
                    'sqlite' => $outcome['result'] === 'round_trip',
                    'pgsql' => $outcome['sqlstate'] === '22P02',
                    default => $outcome['driver_code'] === 1366,
                }, $field);
            }
            foreach (['tie' => [2, 3], 'hidden' => [1, 2], 'read' => [1, 1], 'cleared' => [null, 0]] as $stage => [$last, $unread]) {
                $case = $run['conversation'][$stage];
                Fixture::check(array_values($case['latest']) === array_fill(0, 4, $last), 'Latest mismatch: '.$stage);
                Fixture::check(array_values($case['unread']) === array_fill(0, 4, $unread) && $case['exists'] === ($unread > 0), 'Unread mismatch: '.$stage);
            }
            $preview = $run['morph_command']['preview'];
            $apply = $run['morph_command']['apply'];
            Fixture::check($preview['exit'] === 0 && ! $preview['schema_unchanged'] && ! $preview['column_changes'], 'Review preview DDL');
            Fixture::check(count(array_filter($preview['added_indexes_and_existing_equivalents'])) === 4, 'Missing duplicate index evidence');
            Fixture::check($apply['exit'] === (int) ($engine === 'sqlite') && count($apply['column_changes']) === ($engine === 'sqlite' ? 0 : 3), 'Conversion scope');
            if ($engine === 'sqlite') {
                $fresh = probe('schema', $variant);
                // Verify the exact pre-Phase-07 catalog after subtracting the two approved additions.
                Fixture::check($fresh['rolled_back'] === 14 && $fresh['reinstalled'], 'Current migration cycle');
                $prefix = $fresh['prefix'];
                foreach ([
                    'participants' => ['participants_active_idx', ['conversation_id', 'exited_at', 'id']],
                    'join_requests' => ['join_requests_page_idx', ['joinable_id', 'joinable_type', 'status', 'created_at', 'id']],
                ] as $table => [$name, $columns]) {
                    Fixture::check($fresh['tables'][$prefix.$table]['indexes'][$prefix.$name] === $columns, 'New lookup mismatch');
                    unset($fresh['tables'][$prefix.$table]['indexes'][$prefix.$name]);
                }
                $child = &$fresh['foreign_keys'][$prefix.'participants.conversation_id'];
                $child['leading_indexes'] = array_values(array_diff($child['leading_indexes'], [$prefix.'participants_active_idx']));
                unset($child);
                Fixture::check(array_pop($fresh['unindexed_by_stage']) === [], 'Lost key coverage');
                Fixture::check(array_values($fresh['host_indexes']['survived_down']) === [true, true, true, true], 'Consumer index loss');
                $currentPreview = $fresh['morph_command']['preview'];
                Fixture::check($currentPreview['schema_unchanged'] && ! $currentPreview['added_indexes_and_existing_equivalents'], 'Preview changed schema');
                Fixture::check($fresh['morph_command']['apply']['schema_unchanged'] && $fresh['morph_command']['apply']['exit'] === 1, 'SQLite morph behavior');
                foreach (['tables', 'foreign_keys', 'identity', 'conversation', 'unindexed_by_stage'] as $field) {
                    Fixture::check($run[$field] === $fresh[$field], 'SQLite drift: '.$field);
                }
            } else {
                Fixture::check($apply['uuid_round_trips'] === ['actions.actionable_id', 'actions.actor_id', 'attachments.attachable_id'], 'Unexpected UUID conversion');
                Fixture::check(str_contains($run['ddl_probe'], $engine === 'pgsql' ? 'concurrently' : 'algorithm=inplace, lock=none'), 'Online index probe');
                $held = $run['held_write'];
                Fixture::check($held['outcome'] === 'lock timeout' && $held['elapsed_ms'] > 0, 'Missing lock contention result');
                Fixture::check($engine === 'pgsql'
                    ? $held['sqlstate'] === '55P03' && $held['index_state'] === 'invalid'
                    : $held['driver_code'] === 1205 && $held['index_state'] === 'absent', 'Unexpected index after timeout');
            }
        }
    }
}

function verifyRollback(): void
{
    $samples = [];
    foreach (evidence('rollback') as $result) {
        Fixture::check($result['integrity'] === 'ok' && $result['fk'] === 1, 'Expected valid foreign keys');
        $samples[$result['messages']][$result['scenario']] = $result;
    }
    $large = $samples[200000];
    $full = $large['full'];
    $slow = array_find($full['ddl'], fn ($query) => $query['sql'] === 'drop table if exists "wirechat_messages"');
    Fixture::check($slow['ms'] === $full['drop_messages_ms'] && $slow['ms'] > 0.99 * $full['total_ms'], 'Dominant DDL');
    Fixture::check(count($full['down_ms']) === 13 && $full['remaining_tables'] === ['migrations'], 'Full teardown');
    Fixture::check($large['step-2']['reactions_after_reinstall'] === 1 && $large['step-3']['reactions_after_reinstall'] === 0, 'Reaction lifetime');
    foreach (['reply-index', 'partial-analyzed', 'partial-mixed', 'reply-mixed'] as $scenario) {
        $case = $large[$scenario];
        Fixture::check(str_contains(implode(' ', $case['drop_plan']), 'reply_id=?') && $case['drop_messages_ms'] < $slow['ms'], $scenario);
    }
    Fixture::check($large['partial-mixed']['reply_count'] === 20000, 'Reply distribution');
    foreach (['full', 'participant-index', 'reply-index', 'partial-analyzed'] as $scenario) {
        $run = probe('rollback', $scenario, '4000');
        Fixture::check($run['drop_plan'] === $samples[4000][$scenario]['drop_plan'], 'Pre-down plan drift: '.$scenario);
        Fixture::check(str_contains(implode(' ', $run['effective_drop_plan']), 'reply_id=?'), 'Missing reply lookup at DROP');
    }
    foreach ([1, 2, 3, 4] as $steps) {
        $run = probe('rollback', 'step-'.$steps, '100');
        Fixture::check($run['reactions_after_reinstall'] === (int) ($steps < 4), 'Reaction lifetime during current rollback');
    }
    $participant = evidence('participant');
    foreach (['before', 'after', 'analyzed', 'partial', 'mixed'] as $stage) {
        foreach (['authored_0', 'authored_1000'] as $load) {
            $trial = $participant[$stage][$load];
            $values = $trial['samples_ms'];
            sort($values);
            Fixture::check(count($values) === 11 && $values[5] === $trial['median_ms'], 'Participant sample mismatch');
        }
    }
}

function verifyOwnership(): void
{
    $saved = evidence('ownership');
    $current = probe('ownership');
    $checks = 0;
    foreach ($current as $migration) {
        foreach ($migration as $name => $cases) {
            foreach ($cases as $case => $result) {
                $checks++;
                $expected = match ($case) {
                    'absent' => ['up' => 'created', 'down' => 'removed package indexes'],
                    'partial_other_name', 'replacement_after_up' => ['up' => 'created', 'down' => 'preserved'],
                    'same_name_other_table', 'same_name_other_columns', 'conflict_plus_equivalent' => [
                        'up' => 'conflict detected before DDL', 'new_indexes_on_failure' => 0, 'down' => 'not run',
                    ],
                    default => ['up' => 'skipped', 'down' => 'preserved'],
                };
                Fixture::check($result === $expected, 'Ownership drift: '.$name.' '.$case);
            }
        }
    }
    Fixture::check($checks === 81, 'Current ownership coverage');
    $count = 0;
    foreach ($saved as $migration) {
        foreach ($migration as $name => $cases) {
            $count += count($cases);
            Fixture::check($cases['other_name']['down'] === 'preserved' && $cases['same_name_other_columns']['down'] === 'not run', $name);
            Fixture::check($cases['same_name']['down'] === 'lost host index' && $cases['same_name_unique']['down'] === 'lost host index', $name);
        }
    }
    Fixture::check($count === 63, 'Ownership coverage');
    foreach (evidence('schema') as $engine) {
        foreach ($engine as $run) {
            Fixture::check(array_values($run['host_indexes']['survived_down']) === [false, false], 'Review host collision finding');
        }
    }
}

function verifyOverlaps(): void
{
    $report = evidence('overlaps');
    $fresh = probe('overlaps');
    Fixture::check($report['integrity'] === 'ok' && $report['cases']['messages']['rows'] === 200000, 'Fixture integrity');
    foreach (['actions', 'join_requests', 'messages', 'settings'] as $table) {
        $case = $report['cases'][$table];
        Fixture::check(count($case['pages']) === 2 && min($case['pages']) > 0, 'Missing size measurement');
        foreach (['both', 'without_short'] as $variant) {
            $samples = $case['insert_us'][$variant];
            sort($samples);
            Fixture::check(count($samples) === 11 && $case['median_insert_us'][$variant] === $samples[5], 'Insert sample mismatch');
            foreach (['fresh', 'analyzed'] as $stats) {
                foreach ($case['reads'][$stats][$variant] as $query => $trial) {
                    $actual = $fresh['cases'][$table]['reads'][$stats][$variant][$query];
                    Fixture::check($trial['plan'] === $actual['plan'] && $trial['rows'] === $actual['rows'], 'Plan drift: '.$query);
                }
            }
        }
    }
    Fixture::check($fresh['fk_delete_plan'] === $report['fk_delete_plan'], 'Foreign key plan drift');

    $servers = evidence('server-overlaps');
    foreach (['pgsql', 'mysql', 'mariadb'] as $engine) {
        foreach (['both', 'without_short'] as $mode) {
            $run = $servers[$engine][$mode];
            Fixture::check($run['engine'] === $engine && $run['mode'] === $mode && $run['batch'] === 5000, 'Unexpected server workload');
            Fixture::check($run['message_keys_unchanged'] && $run['unique_owner'], 'Lost constraint');
            foreach ($report['cases'] as $table => $baseline) {
                $case = $run['cases'][$table];
                Fixture::check($case['rows'] === $baseline['rows'] && $case['bytes'][$baseline['alternative']] > 0, 'Missing server measurement');
                Fixture::check(isset($case['bytes'][$baseline['short']]) === ($mode === 'both'), 'Wrong overlap variant');
                Fixture::check($case['repeat']['same_plan_nodes_and_result_ids'], 'Server result drift');
                foreach ([$case, $case['repeat']] as $series) {
                    $samples = $series['insert_ms'];
                    sort($samples);
                    Fixture::check(count($samples) === 11 && $samples[5] === $series['median_ms'], 'Server insert sample mismatch');
                }
                foreach ($case['reads'] as $key => $query) {
                    $reference = $servers[$engine]['both']['cases'][$table]['reads'][$key];
                    Fixture::check($query['nodes'] && $query['result_ids'] === $reference['result_ids'], 'Unexpected server lookup: '.$key);
                }
            }
        }
    }
}

function verifyReport(): void
{
    $root = dirname(__DIR__, 3);
    $changed = (new Process(['git', 'diff', '--name-only', '58c9b821', '--', 'database/migrations', 'config/wirechat.php'], $root))->mustRun()->getOutput();
    $allowed = [
        'database/migrations/2024_11_01_000004_create_wirechat_messages_table.php',
        'database/migrations/2026_12_25_000002_add_wirechat_performance_indexes.php',
        'database/migrations/2026_12_25_000003_add_wirechat_lookup_indexes.php',
        'database/migrations/2026_12_26_000002_add_wirechat_group_lookup_indexes.php',
    ];
    Fixture::check(! array_diff(array_filter(explode("\n", $changed)), $allowed), 'Unexpected migration or config change');
    foreach ($allowed as $file) {
        Fixture::check(is_file($root.'/'.$file), 'Missing migration '.$file);
    }
    $guide = file_get_contents($root.'/docs/audit/phase-07/README.md');
    foreach (['58c9b821', '000002', '000003', 'index-scale.json', '42-upgrade-path.md', 'LIMITATIONS', 'reply_id', 'participantable_id'] as $topic) {
        Fixture::check(str_contains($guide, $topic), 'Missing topic: '.$topic);
    }
    foreach (glob($root.'/docs/audit/phase-07/metrics/*.json') as $path) {
        Fixture::check(str_contains($guide, 'metrics/'.basename($path)), 'Missing evidence link');
    }
    preg_match_all('~\]\((?!https?://)([^)]+)\)~', $guide, $matches);
    foreach ($matches[1] as $path) {
        Fixture::check(file_exists($root.'/docs/audit/phase-07/'.$path), 'Broken link: '.$path);
    }
}

$target = $argv[1] ?? '';
match ($target) {
    'schema' => verifySchema(),
    'rollback' => verifyRollback(),
    'ownership' => verifyOwnership(),
    'overlaps' => verifyOverlaps(),
    'report' => verifyReport(),
    default => throw new InvalidArgumentException('Use schema, rollback, ownership, overlaps or report'),
};
echo 'Verified '.$target.PHP_EOL;
