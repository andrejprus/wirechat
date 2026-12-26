<?php

use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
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
(new Catalog($run))->analyze();
$viewer = $run->viewer(2);
$report = ['engine' => $db->getDriverName(), 'version' => $db->getServerVersion(), 'groups' => $n, 'history' => $rows];
$latest = fn () => Message::query()->select('wirechat_messages.id')
    ->whereColumn('wirechat_messages.conversation_id', 'wirechat_conversations.id')
    ->orderByDesc('wirechat_messages.created_at')->orderByDesc('wirechat_messages.id')->limit(1);
foreach (['count', 'indicator'] as $name) {
    $indicator = $name === 'indicator';
    $scope = $indicator ? 'withUnreadExistsFor' : 'withUnreadCountFor';
    $column = $indicator ? 'has_unread_messages' : 'unread_messages_count';
    $base = fn () => Conversation::query()->whereIn('wirechat_conversations.id', range(1, 10))
        ->whereHasParticipant($viewer->getKey(), $viewer->getMorphClass())->orderBy('wirechat_conversations.id');
    $aggregate = $indicator ? Conversation::unreadExistsSubqueryFor($viewer) : Conversation::unreadCountSubqueryFor($viewer);
    $original = $base()->addSelect([$column => clone $aggregate]);
    $trial = $base()->addSelect([$column => (new UnreadMessages($viewer))->forList($indicator)]);
    $alternatives = [];
    if ($db->getDriverName() === 'mysql' || $db->getDriverName() === 'mariadb') {
        // Compare forced and advisory history access only on this known synthetic schema.
        if ($indicator) {
            $aggregate->reorder()->orderByDesc('wirechat_messages.conversation_id')->orderByDesc('wirechat_messages.created_at');
            $alternatives['ordered'] = $base()->addSelect([$column => clone $aggregate]);
        }
        $forced = (clone $aggregate)->forceIndex('wirechat_messages_conv_date_idx');
        $alternatives['forced'] = $base()->addSelect([$column => $forced]);
        if ($db->getDriverName() === 'mysql') {
            $advisory = (clone $aggregate)->select([])->selectRaw('/*+ INDEX(wirechat_messages wirechat_messages_conv_date_idx) */ '.($indicator ? '1' : 'count(*)'));
            $alternatives['advisory'] = $base()->addSelect([$column => $advisory]);
        }
    }
    foreach ([
        'original' => $original,
        'scalar' => $trial,
        ...$alternatives,
        'production' => $base()->{$scope}($viewer),
        'list_before' => (clone $original)->addSelect(['wirechat_last_message_id' => $latest()]),
        'list_after' => $base()->{$scope}($viewer)->withLastMessageId(),
    ] as $query => $builder) {
        $sample = $run->read($builder, 5);
        $report[$name][$query] = $sample;
        Fixture::check($sample['rows'] === 10, 'Wrong list length');
        $reference = str_starts_with($query, 'list_') ? 'list_before' : 'original';
        Fixture::check($sample['result_digest'] === $report[$name][$reference]['result_digest'], 'List drift');
        fwrite(STDERR, "{$name} {$query} ".$sample['median_ms'].PHP_EOL);
    }
}
echo json_encode($report, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)."\n";
