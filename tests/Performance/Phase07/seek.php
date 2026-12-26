<?php

use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Queries\GroupMembership;
use Wirechat\Wirechat\Queries\MessageHistory;
use Wirechat\Wirechat\Tests\Performance\Phase07\Catalog;
use Wirechat\Wirechat\Tests\Performance\Phase07\Experiment;
use Wirechat\Wirechat\Tests\Performance\Phase07\Workload;
use Wirechat\Wirechat\Tests\Performance\Schema\Fixture;

require dirname(__DIR__, 3).'/vendor/autoload.php';

$run = new Experiment(new Fixture(false, 'wirechat_', array_slice($argv ?? [], 2)));
$db = $run->db;
$run->fixture->install();
$n = 10000;
$rows = 200000;
Workload::seed($run, $n);
Workload::appendHistory($run, $n, $rows);
(new Catalog($run))->analyze();
$run->viewer(2);
$chat = Conversation::findOrFail(1);
$history = new MessageHistory($chat);
$report = ['engine' => $db->getDriverName(), 'version' => $db->getServerVersion(), 'groups' => $n, 'history' => $rows];
foreach ([1, 2] as $group) {
    $conv = Conversation::findOrFail($group);
    $active = $conv->participants()->orderBy('id')->limit(6);
    $ordered = $conv->participants()->orderBy('exited_at')->orderBy('id')->limit(6);
    $label = 'roster_'.$group;
    foreach (['id' => $active, 'by_exit' => $ordered, 'preview' => GroupMembership::preview($conv)] as $variant => $q) {
        $report[$label][$variant] = $run->read($q, 9);
        Fixture::check($report[$label]['id']['result_digest'] === $report[$label][$variant]['result_digest'], 'Roster drift');
    }
}
foreach ([100002, 10002, 190002] as $at) {
    $id = 1000000 + $at;
    $cursor = gmdate('Y-m-d H:i:s', 1769904000 + intdiv($at - 1, 4));
    foreach (['before' => '<', 'after' => '>'] as $side => $op) {
        $base = fn () => $chat->messages()->getQuery();
        $order = $op === '<' ? 'desc' : 'asc';
        $loose = fn () => $base()->where('created_at', $op.'=', $cursor);
        $expanded = fn ($q) => $q->where('created_at', $op, $cursor)
            ->orWhere(fn ($same) => $same->where('created_at', $cursor)->where('id', $op, $id));
        $keys = ['created_at', 'id'];
        $queries = [
            'original' => $history->{$side}($cursor, $id),
            'expanded' => $base()->where($expanded),
            'bounded' => $loose()->where($expanded),
            'row' => $loose()->whereRowValues($keys, $op, [$cursor, $id]),
            'covering' => $history->{$side}($cursor, $id)->select('created_at', 'id'),
        ];
        if ($db->getDriverName() === 'mysql') {
            $queries['forced_trial'] = $history->{$side}($cursor, $id)->forceIndex(Wirechat::formatTableName('messages_conv_date_idx'));
            if ($at === 100002) {
                foreach ([
                    'name' => 'INDEX(wirechat_messages wirechat_messages_conv_date_idx)',
                    'guess' => 'INDEX(wirechat_messages missing_history_index)',
                    'all' => 'INDEX(wirechat_messages)',
                    'join' => 'JOIN_INDEX(wirechat_messages)',
                    'order' => 'ORDER_INDEX(wirechat_messages)',
                    'skip' => 'NO_INDEX(wirechat_messages wirechat_messages_conversation_id_index)',
                    'prefer' => "SET_VAR(optimizer_switch='prefer_ordering_index=off')",
                ] as $key => $hint) {
                    $queries[$key] = $history->{$side}($cursor, $id)->selectRaw("/*+ {$hint} */ *");
                }
            }
            $queries['ordered_range'] = $loose()->where($expanded)->orderBy('conversation_id', $order);
        }
        foreach ($queries as $name => $query) {
            $query->orderBy('created_at', $order)->orderBy('id', $order)->limit(20);
            $result = $run->read($query, 5);
            $expected = range($side === 'before' ? $id - 1 : $id + 1, $side === 'before' ? $id - 20 : $id + 20);
            Fixture::check(array_column($query->toBase()->get()->all(), 'id') === $expected, 'Changed cursor results');
            if ($name !== 'original' && $name !== 'covering') {
                Fixture::check($report['cases'][$at][$side]['original']['result_digest'] === $result['result_digest'], 'Changed hydration input');
            }
            $report['cases'][$at][$side][$name] = $result;
            fwrite(STDERR, "{$at} {$side} {$name} ".$result['median_ms'].' '.($result['plan']['explain'][0]->type ?? '').' '.($result['plan']['explain'][0]->key_len ?? '').PHP_EOL);
        }
        $page = $side === 'before' ? 'olderPage' : 'newerPage';
        $actual = $run->window(fn () => $history->{$page}($cursor, $id, 20), $expected);
        Fixture::check($actual['result_digest'] === $report['cases'][$at][$side]['original']['result_digest'], 'Production page drift');
        Fixture::check(str_contains($actual['sql'], '/*+ INDEX(') === ($db->getDriverName() === 'mysql'), 'Wrong driver for index hint');
        $report['cases'][$at][$side]['production'] = $actual;
        if ($side === 'after') {
            $report['cases'][$at][$side]['inclusive'] = $run->window(fn () => $history->newerPage($cursor, $id, 20, inclusive: true), range($id, $id + 19));
        }
    }
}
if ($db->getDriverName() === 'mysql') {
    // No installation is required to own the canonical name. Keep the same columns.
    $db->statement('alter table wirechat_messages rename index wirechat_messages_conv_date_idx to host_timeline');
    $report['renamed'] = $run->window(fn () => $history->olderPage($cursor, $id, 20), range($id - 1, $id - 20));
    Fixture::check($report['renamed']['result_digest'] === $report['cases'][$at]['before']['original']['result_digest'], 'Host key fallback failed');
}
echo json_encode($report, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)."\n";
