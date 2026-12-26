<?php

use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Tests\Performance\Phase07\Catalog;
use Wirechat\Wirechat\Tests\Performance\Phase07\Experiment;
use Wirechat\Wirechat\Tests\Performance\Phase07\Workload;
use Wirechat\Wirechat\Tests\Performance\Schema\Fixture;

require dirname(__DIR__, 3).'/vendor/autoload.php';

$run = new Experiment(new Fixture(false, 'wirechat_', array_slice($argv ?? [], 2)));
$db = $run->db;
$run->fixture->install();
$n = 10000;
$rows = getenv('WIRECHAT_LATEST_SHORT') === '1' ? 20000 : 200000;
Workload::seed($run, $n);
Workload::appendHistory($run, $n, $rows);
(new Catalog($run))->analyze();
$run->viewer(2);
$driver = $db->getDriverName();
$report = ['engine' => $driver, 'version' => $db->getServerVersion(), 'groups' => $n, 'history' => $rows];
$variants = ['original' => '', 'equality' => ''];
if ($driver === 'mysql' && $rows === 20000) {
    $variants += [
        'index' => 'INDEX(wirechat_messages wirechat_messages_conv_date_idx)',
        'equality_and_index' => 'INDEX(wirechat_messages wirechat_messages_conv_date_idx)',
        'order_index' => 'ORDER_INDEX(wirechat_messages wirechat_messages_conv_date_idx)',
        'skip_short' => 'NO_INDEX(wirechat_messages wirechat_messages_conversation_id_index)',
        'sort_on_outer' => 'NO_SEMIJOIN() INDEX(wirechat_messages wirechat_messages_conv_date_idx)',
    ];
}
if ($driver === 'mysql' && $rows === 200000) {
    $variants['equality_and_index'] = 'INDEX(wirechat_messages wirechat_messages_conv_date_idx)';
}
$base = fn () => Conversation::query()->whereKey([1, 2, 3, 4, 5])->orderBy('id');
foreach ($variants as $name => $hint) {
    $message = new Message;
    $key = $message->getQualifiedKeyName();
    $sub = $message->newQuery()
        ->whereColumn('wirechat_messages.conversation_id', 'wirechat_conversations.id');
    if ($hint) {
        $sub->selectRaw("/*+ {$hint} */ wirechat_messages.id");
    } else {
        $sub->select($key);
    }
    if (str_starts_with($name, 'equality')) {
        $sub->orderByDesc('wirechat_messages.conversation_id');
    }
    $sub->orderByDesc('wirechat_messages.created_at')->orderByDesc($key)->limit(1);
    $query = $base()->addSelect(['wirechat_last_message_id' => $sub]);
    $sample = $run->read($query, 5);
    $report['queries'][$name] = $sample;
    Fixture::check($sample['result_digest'] === $report['queries']['original']['result_digest'], 'Result drift');
    fwrite(STDERR, "{$name} ".$sample['median_ms'].PHP_EOL);
}
$actual = $base()->withLastMessageId();
Fixture::check((clone $actual)->firstOrFail()->getAttribute('wirechat_last_message_id') === 1000000 + $rows - 500, 'Wrong visible newest message');
$report['queries']['production'] = $run->read($actual, 5);
Fixture::check($report['queries']['production']['result_digest'] === $report['queries']['original']['result_digest'], 'Projection drift');
$selected = $driver === 'mysql' ? 'equality' : 'original';
Fixture::check($report['queries']['production']['sql'] === $report['queries'][$selected]['sql'], 'Unexpected history order');
echo json_encode($report, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)."\n";
