<?php

use App\Models\User;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Queries\UnreadMessages;
use Wirechat\Wirechat\Tests\Performance\Phase07\Catalog;
use Wirechat\Wirechat\Tests\Performance\Phase07\Experiment;
use Wirechat\Wirechat\Tests\Performance\Phase07\Profiles;
use Wirechat\Wirechat\Tests\Performance\Phase07\UpgradeCycle;
use Wirechat\Wirechat\Tests\Performance\Phase07\Workload;
use Wirechat\Wirechat\Tests\Performance\Schema\Fixture;
use Wirechat\Wirechat\Tests\Support\SchemaIntegrity;

require dirname(__DIR__, 3).'/vendor/autoload.php';

$profile = $argv[1] ?? 'SMALL';
$history = in_array($profile, ['100', '10000', '200000'], true);
Fixture::check($history || isset(Profiles::SIZES[$profile]), 'Choose XS, SMALL, MEDIUM, LARGE, XL, XXL or 100, 10000, 200000');
$run = new Experiment(new Fixture);
$db = $run->db;
$catalog = new Catalog($run);
$seed = new Profiles($run);
$report = ['profile' => $profile, 'environment' => $catalog->environment()];
if ($history) {
    $n = (int) $profile;
    $seed->history($n);
} else {
    $n = Profiles::SIZES[$profile][0] * 10;
    $seed->mixed($profile);
}
$report['users'] = $db->table('users')->count();
$report['messages'] = $n;
$messages = Wirechat::messageModelTable();
$participants = Wirechat::participantModelTable();
$cycle = new UpgradeCycle($run);
$queries = $history ? $seed->historyReads($n) : $seed->mixedReads();
$reads = fn () => array_map(fn ($builder) => $run->read($builder, 5), $queries);
$write = function () use ($db, $participants, $messages, $history, $n, $run) {
    $writes = [
        'message_insert' => fn () => $db->table($messages)->insert(['body' => 'sample', 'conversation_id' => 1, 'participant_id' => 1, 'created_at' => Workload::AT]),
        'touch' => fn () => $db->table(Wirechat::conversationModelTable())->where('id', 1)->update(['updated_at' => Workload::AT]),
        'read_marker' => fn () => $db->table($participants)->where('id', 1)->update(['conversation_read_at' => Workload::AT, 'updated_at' => Workload::AT]),
        'member_add' => fn () => $db->table($participants)->insert(['conversation_id' => 1, 'participantable_id' => $n + 10, 'participantable_type' => User::class, 'role' => 'participant']),
        'member_exit' => fn () => $db->table($participants)->where('id', 2)->update(['exited_at' => Workload::AT]),
    ];
    if ($history) {
        foreach ([3 => 'few', 4 => 'reactor', 5 => 'past'] as $id => $case) {
            $writes['delete_'.$case] = fn () => $db->table($participants)->where('id', $id)->delete();
        }
    }

    return array_map(fn ($operation) => $run->write($operation, 7), $writes);
};
$unread = function () use ($run, $db, $participants, $n) {
    $viewer = $run->viewer(1);
    $chat = Conversation::findOrFail(1);
    $last = $n - intdiv($n, 10);
    $stamp = fn ($id) => gmdate('Y-m-d H:i:s', 1700000000 + intdiv($id - 1, 4));
    $result = [];
    foreach (['none' => $n, 'boundary' => $last, 'one' => $last - 4, 'recent' => $last - 8, 'many' => intdiv($last, 2), 'all' => null] as $case => $after) {
        $db->beginTransaction();
        try {
            $db->table($participants)->where('id', 1)->update(['conversation_read_at' => $after === null ? null : $stamp($after)]);
            if ($case === 'one') {
                // All but the last message inside this tied second are by the reader.
                $table = Wirechat::messageModelTable();
                $db->table($table)->whereBetween('id', [$after + 1, $last - 1])->update(['participant_id' => 1]);
                $db->table($table)->where('id', $last)->update(['participant_id' => 2]);
            }
            $window = (new UnreadMessages($viewer))->inConversation($chat)->toBase();
            $count = $run->read((clone $window)->selectRaw('count(*) as aggregate'), 3);
            $exists = $run->read((clone $window)->selectRaw('1')->limit(1), 3);
            $offset = $after === null ? 0 : min($last, intdiv($after + 3, 4) * 4);
            $expected = $case === 'one' ? 1 : $last - $offset - max(0, intdiv($last, 3) - max(intdiv($offset, 3), 1));
            Fixture::check($count['value'] === $expected && $exists['rows'] === (int) ($expected > 0), 'Unread drift: '.$case);
            $result[$case] = ['count' => $count, 'exists' => $exists, 'expected' => $expected];
        } finally {
            $db->rollBack();
        }
    }

    return $result;
};
foreach (['before', 'after'] as $stage) {
    if ($stage === 'after') {
        $report['migration'] = $cycle->cycle();
    }
    $report[$stage]['pragmas'] = $catalog->pragmas();
    $report[$stage]['unrefreshed'] = $reads();
    $db->statement('analyze');
    $report[$stage]['reads'] = $reads();
    $report[$stage]['writes'] = $write();
    if ($history) {
        $report[$stage]['unread'] = $unread();
        $db->beginTransaction();
        try {
            $db->table(Wirechat::actionModelTable())->where('actor_id', 1)->update(['type' => 'archive']);
            foreach (['latest_10', 'latest_50', 'last_visible'] as $name) {
                $report[$stage]['visible_head'][$name] = $run->read($queries[$name], 7);
            }
            Fixture::check((clone $queries['last_visible'])->firstOrFail()->getAttribute('wirechat_last_message_id') === $n, 'Unexpected newest row');
        } finally {
            $db->rollBack();
        }
    }
    $report[$stage]['allocated_bytes'] = $run->allocatedBytes();
    $report[$stage]['statistics'] = $db->select('select * from sqlite_stat1 order by tbl,idx');
    fwrite(STDERR, $profile.' '.$stage.' measured'.PHP_EOL);
}

foreach ($report['before']['reads'] as $key => $query) {
    foreach (['before', 'after'] as $stage) {
        foreach (['unrefreshed', 'reads'] as $pass) {
            Fixture::check($report[$stage][$pass][$key]['result_digest'] === $query['result_digest'], 'Result drift on '.$key);
        }
    }
}

// SQLite lacks dbstat in this PHP build. Isolate each drop under its own
// transaction and check page recovery. No database or source copy is made.
$report['index_bytes'] = $catalog->sizes()['index_bytes'];
$report['checks'] = (new SchemaIntegrity($db))->counts();
Fixture::check(! array_filter($report['checks']), 'Integrity findings on generated data');
$run->checkSqlite();
$report['optimize'] = $db->select('pragma optimize');
$report['integrity'] = 'ok';
$report['peak_php_bytes'] = memory_get_peak_usage(true);
echo json_encode($report, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)."\n";
