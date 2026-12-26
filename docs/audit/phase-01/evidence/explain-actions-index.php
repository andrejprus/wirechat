<?php

$pdo = new PDO('sqlite::memory:');
$pdo->exec('create table wirechat_actions (id integer primary key, actionable_id integer not null, actionable_type varchar not null, actor_id integer not null, actor_type varchar not null, type varchar not null, data varchar, created_at datetime, updated_at datetime)');
foreach (['(actionable_id, actionable_type)', '(actor_id, actor_type)', '(type)'] as $i => $cols) {
    $pdo->exec("create index i$i on wirechat_actions $cols");
}
$sql = "explain query plan select 1 from wirechat_actions where actionable_id = 1 and actionable_type = 'm' and actor_id = 1 and actor_type = 'u' and type = 'delete'";
$plan = fn () => implode(' | ', array_column($pdo->query($sql)->fetchAll(), 'detail'));
echo 'baseline: ', $plan(), PHP_EOL;
$pdo->exec('create index wirechat_actions_target_type_idx on wirechat_actions (actionable_id, actionable_type, type)');
echo 'with 000003: ', $plan(), PHP_EOL;
echo 'sqlite ', $pdo->query('select sqlite_version()')->fetchColumn(), PHP_EOL;
