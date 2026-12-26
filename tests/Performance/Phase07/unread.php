<?php

use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Queries\UnreadMessages;
use Wirechat\Wirechat\Tests\Performance\Phase07\Catalog;
use Wirechat\Wirechat\Tests\Performance\Phase07\Experiment;
use Wirechat\Wirechat\Tests\Performance\Phase07\Workload;
use Wirechat\Wirechat\Tests\Performance\Schema\Fixture;

require dirname(__DIR__, 3).'/vendor/autoload.php';

$run = new Experiment(new Fixture(false, 'wirechat_', array_slice($argv ?? [], 2)));
$db = $run->db;
$run->fixture->install();
$n = 1000;
$rows = 20000;
Workload::seed($run, $n);
Workload::appendHistory($run, $n, $rows);
$catalog = new Catalog($run);
$catalog->analyze();
$reader = $run->viewer(2);
$report = ['engine' => $db->getDriverName(), 'version' => $db->getServerVersion(), 'groups' => $n, 'history' => $rows];
$participants = Wirechat::participantModelTable();
$messages = Wirechat::messageModelTable();
$conversations = Wirechat::conversationModelTable();
$markers = fn () => Participant::query()->whereParticipantable($reader);
$base = fn () => Message::query()->whereIsNotOwnedBy($reader);
$split = function ($total) use ($messages, $markers, $base, $conversations, $db) {
    $table = $base()->joinSub($markers()->select('conversation_id', 'conversation_read_at'), 'reader', fn ($join) => $join->on('reader.conversation_id', '=', $messages.'.conversation_id'))->selectRaw('count(*) as aggregate');
    if (! $total) {
        $table->whereColumn($messages.'.conversation_id', $conversations.'.id');
    }
    $unread = (clone $table)->whereNull('reader.conversation_read_at');
    $range = $table->whereNotNull('reader.conversation_read_at')->whereColumn($messages.'.created_at', '>', 'reader.conversation_read_at');
    $union = $range->toBase()->unionAll($unread->toBase());

    return $total ? $db->query()->fromSub($union, 'both_cases')->selectRaw('sum(aggregate) as aggregate') : $union->orderByDesc('aggregate')->limit(1);
};
foreach (['recent', 'absent', 'null', 'complete'] as $name) {
    $db->beginTransaction();
    try {
        if ($name === 'absent') {
            $db->table($participants)->where('id', $n + 1)->update(['exited_at' => Workload::AT]);
        }
        if ($name === 'null') {
            $db->table($participants)->where('id', $n + 1)->update(['conversation_read_at' => null]);
        }
        if ($name === 'complete') {
            $db->table($participants)->where('id', $n + 1)->update(['conversation_read_at' => Workload::AT]);
        }
        $baseline = (new UnreadMessages($reader))->forAggregate()->selectRaw('count(*) as aggregate');
        foreach (['list', 'exists', 'total'] as $target) {
            $total = $target === 'total';
            $exists = $target === 'exists';
            $original = $exists ? Conversation::unreadExistsSubqueryFor($reader) : ($total ? $baseline : (clone $baseline)->whereColumn($messages.'.conversation_id', $conversations.'.id'));
            $variants = ['original' => $original];
            if (! $total) {
                $variants['scalar'] = (new UnreadMessages($reader))->forList($exists);
            }
            if (! $exists) {
                $variants['split'] = $split($total);
            }
            foreach ($variants as $id => $sub) {
                $basis = $total ? $sub : Conversation::query()->whereKey(1)->select('id')->addSelect(['aggregate' => $sub]);
                $reading = $run->read($basis, 5);
                if ($id === 'scalar') {
                    $scope = $exists ? 'withUnreadExistsFor' : 'withUnreadCountFor';
                    $listed = Conversation::query()->whereKey(1)->select('id')->{$scope}($reader, 'aggregate');
                    $chosen = $db->getDriverName() === 'mariadb' && ! $exists
                        ? Conversation::query()->whereKey(1)->select('id')->addSelect(['aggregate' => Conversation::unreadCountSubqueryFor($reader)])
                        : $basis;
                    Fixture::check($listed->toSql() === $chosen->toSql() && $listed->getBindings() === $chosen->getBindings(), 'Production scope mismatch');
                    Fixture::check($report['cases'][$name][$target]['original']['result_digest'] === $reading['result_digest'], 'List result type or cardinality drift');
                }
                $report['cases'][$name][$target][$id] = $reading;
                Fixture::check((int) $reading['value'] === (int) $report['cases'][$name][$target]['original']['value'], 'Unread drift');
                fwrite(STDERR, "{$name} {$target} {$id} ".$reading['value'].' '.$reading['median_ms'].PHP_EOL);
            }
        }
    } finally {
        $db->rollBack();
    }
}
// Fifty independent one-message conversations, including never-read, read and older markers.
$owner = $run->viewer(1);
$db->table($participants)->whereBetween('id', [12, 31])->update(['conversation_read_at' => Workload::AT]);
$db->table($participants)->whereBetween('id', [32, 51])->update(['conversation_read_at' => '2025-01-01 00:00:00']);
foreach (['list', 'exists'] as $target) {
    $q = Conversation::query()->whereBetween('id', [2, 51])->orderBy('id')->select('id');
    $old = $target === 'list' ? Conversation::unreadCountSubqueryFor($owner) : Conversation::unreadExistsSubqueryFor($owner);
    $report['short'][$target]['original'] = $run->read((clone $q)->addSelect(['aggregate' => $old]));
    $scope = $target === 'list' ? 'withUnreadCountFor' : 'withUnreadExistsFor';
    $report['short'][$target]['scalar'] = $run->read($q->{$scope}($owner, 'aggregate'));
    Fixture::check($report['short'][$target]['original']['result_digest'] === $report['short'][$target]['scalar']['result_digest'], 'Short list drift');
}
echo json_encode($report, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)."\n";
