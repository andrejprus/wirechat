<?php

namespace Wirechat\Wirechat\Tests\Performance\Schema;

use Illuminate\Database\Connection;
use Wirechat\Wirechat\Models\Conversation;

final class OverlapWorkload
{
    public static function queries(string $messageType): array
    {
        $latest = Conversation::query()->withLastMessageId()->whereBetween('id', [1, 30])->orderBy('id')->toBase();

        return [
            'messages' => [
                'count' => ['select count(*) from wirechat_messages where conversation_id = ?', [77]],
                'history' => ['select id, created_at from wirechat_messages where conversation_id = ? order by created_at desc, id desc limit 50', [77]],
                'last_visible' => [$latest->toSql(), $latest->getBindings()],
                'id_order' => ['select id from wirechat_messages where conversation_id = ? order by id desc limit 50', [77]],
            ],
            'actions' => [
                'last_visible' => [$latest->toSql(), $latest->getBindings()],
                'target' => ['select * from wirechat_actions where actionable_id = ? and actionable_type = ?', [500, $messageType]],
                'target_type' => ['select * from wirechat_actions where actionable_id = ? and actionable_type = ? and type = ?', [500, $messageType, 'delete']],
            ],
            'join_requests' => [
                'joinable' => ['select * from wirechat_join_requests where joinable_id = ? and joinable_type = ?', [77, 'group']],
                'pending' => ['select count(*) from wirechat_join_requests where joinable_id = ? and joinable_type = ? and status = ?', [77, 'group', 'pending']],
            ],
            'settings' => ['owner' => ['select * from wirechat_settings where owner_type = ? and owner_id = ?', ['user', 77]]],
        ];

    }

    public static function checkLatest(Connection $db, array $query): void
    {
        $selected = $db->select(...$query);
        Fixture::check(count($selected) === 30, 'Expected 30 listed conversations');
        foreach ($selected as $conversation) {
            $expected = $conversation->id * 100 - (int) ($conversation->id % 5 === 0);
            Fixture::check($conversation->wirechat_last_message_id === $expected, 'Visibility or tie-break mismatch');
        }
    }

    public static function candidates(Connection $db, array $queries): array
    {
        $schema = $db->getSchemaBuilder();
        $candidates = [];
        foreach ($schema->getTableListing($schema->getCurrentSchemaName(), schemaQualified: false) as $table) {
            if (! str_starts_with($table, 'wirechat_')) {
                continue;
            }
            $name = substr($table, strlen('wirechat_'));
            $indexes = $schema->getIndexes($table);
            foreach ($indexes as $short) {
                if ($short['unique']) {
                    continue;
                }
                foreach ($indexes as $long) {
                    if ($short !== $long && $short['columns'] === array_slice($long['columns'], 0, count($short['columns']))) {
                        Fixture::check(! isset($candidates[$name]), 'Multiple overlap pairs on '.$name);
                        $candidates[$name] = [$short['name'], $long['name']];
                    }
                }
            }
        }
        Fixture::check(count($candidates) === count($queries) && ! array_diff_key($queries, $candidates), 'Review overlap list after schema changes');

        return $candidates;
    }
}
