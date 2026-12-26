<?php

use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Tests\Performance\Phase07\Experiment;
use Wirechat\Wirechat\Tests\Performance\Schema\Fixture;

require dirname(__DIR__, 3).'/vendor/autoload.php';

// Distinguish the all-NULL planner failure from the normal cost of cascades.
// Only generated data. The partial index is always dropped inside a transaction.
$profile = ['messages' => 50000, 'deleted_per_run' => 20, 'participants' => 201];
$run = new Experiment(new Fixture);
$db = $run->db;
$run->fixture->seedMessages($profile['messages']);
$messages = Wirechat::messageModelTable();
$participants = Wirechat::participantModelTable();
$target = 2;
$run->insert($participants, 199, fn ($i) => [
    'id' => $i + 2, 'conversation_id' => 1, 'role' => 'participant',
    'participantable_id' => $i + 2, 'participantable_type' => 'x',
]);
$db->table($messages)->update(['participant_id' => $db->raw('case when id <= 20 then 2 else 3 + id%199 end')]);
$wrapped = $db->getQueryGrammar()->wrapTable($messages);
$parent = $db->getQueryGrammar()->wrapTable($participants);
$plan = fn ($sql) => array_column($db->select('explain query plan '.$sql, [$target]), 'detail');
$sample = function () use ($plan, $run, $db, $wrapped, $messages, $participants, $target, $parent, $profile) {
    $cascade = $run->write(function () use ($db, $participants, $target) {
        return $db->table($participants)->where('id', $target)->delete();
    }, 5);
    $bulk = fn ($reply) => $db->affectingStatement("insert into {$wrapped} (participant_id,conversation_id,body,reply_id)
        select participant_id,conversation_id,body,{$reply} from {$wrapped} where id <= 500");
    $db->beginTransaction();
    try {
        $db->table($participants)->where('id', $target)->delete();
        Fixture::check($db->table($messages)->count() === $profile['messages'] - $profile['deleted_per_run'], 'Cascade count');
        Fixture::check($db->select('pragma foreign_key_check') === [], 'Dangling replies');
    } finally {
        $db->rollBack();
    }

    return [
        'allocated_bytes' => $run->allocatedBytes(),
        'stats' => $db->table('sqlite_stat1')->where('tbl', $messages)->orderBy('idx')->pluck('stat', 'idx'),
        'message_delete' => $plan("delete from {$wrapped} where id = ?"),
        'member_delete' => $plan("delete from {$parent} where id = ?"),
        'reply_lookup' => $run->read($db->table($messages)->where('reply_id', 1)->select('id')->orderBy('id')->limit(50)),
        'writes' => ['cascade' => $cascade, 'plain_500' => $run->write(fn () => $bulk('null')), 'replies_500' => $run->write(fn () => $bulk('id'))],
    ];
};
$report = ['profile' => $profile, 'sqlite' => $db->getServerVersion()];
foreach ([0, 1, 5, 50, 500, 5000, 45000, 'one_parent'] as $quantity) {
    $db->beginTransaction();
    $one = $quantity === 'one_parent';
    if ($quantity !== 0) {
        $db->table($messages)->where('id', '>', 21)->where('id', '<=', 21 + ($one ? 500 : $quantity))
            ->update(['reply_id' => $one ? 1 : $db->raw('id-1')]);
    }
    $db->statement('analyze');
    $entry = ['replies' => $db->table($messages)->whereNotNull('reply_id')->count(), 'before' => $sample()];
    $start = hrtime(true);
    $db->statement("create index experiment_s1 on {$wrapped} (reply_id) where reply_id is not null");
    $entry['build_ms'] = Experiment::ms($start);
    $db->statement('analyze');
    $entry['after'] = $sample();
    Fixture::check($entry['before']['reply_lookup']['result_digest'] === $entry['after']['reply_lookup']['result_digest'], 'Changed replies');
    $start = hrtime(true);
    $db->statement('drop index experiment_s1');
    $entry['drop_ms'] = Experiment::ms($start);
    $db->rollBack();
    Fixture::check(! $db->getSchemaBuilder()->hasIndex($messages, 'experiment_s1')
        && $db->table($messages)->whereNotNull('reply_id')->doesntExist()
        && $db->table($messages)->count() === $profile['messages'], 'Leaked experiment');
    $report['distribution'][$quantity] = $entry;
    fwrite(STDERR, $quantity.' verified'.PHP_EOL);
}

$run->checkSqlite();
$report['integrity'] = 'ok';
echo json_encode($report, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)."\n";
