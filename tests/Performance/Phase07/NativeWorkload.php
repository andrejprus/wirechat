<?php

namespace Wirechat\Wirechat\Tests\Performance\Phase07;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Symfony\Component\Console\Tester\CommandTester;
use Wirechat\Wirechat\Console\Commands\UpgradeMorphColumns;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Queries\MessageHistory;
use Wirechat\Wirechat\Tests\Performance\Schema\Fixture;

/** Native SELECT plans and transactional writes. All results kept in memory contain generated fixture values only. */
final readonly class NativeWorkload
{
    public function __construct(private Experiment $run) {}

    public function sample(int $n, bool $large = false): array
    {
        $db = $this->run->db;
        $reads = Workload::reads($this->run, $n);
        $viewer = $this->run->viewer(2);
        $reads['history'] = Conversation::findOrFail(1)->messages()->latest()->orderByDesc('id')->limit(50);
        $reads['unread'] = Conversation::query()->withUnreadCountFor($viewer)->withUnreadExistsFor($viewer)->whereKey(1);
        $reads['member'] = Participant::query()->where('conversation_id', 1)->whereParticipantable($viewer)->limit(1);
        $reads['author'] = $db->table(Wirechat::messageModelTable())->where('participant_id', $n + 1)->limit(1);
        $reads['reaction_owner'] = $db->table(Wirechat::messageReactionModelTable())->where('participant_id', 1)->limit(1);
        $reads['group'] = Group::query()->where('conversation_id', 1)->limit(1);
        if ($large) {
            $reads['unread_reference'] = Conversation::query()->addSelect([
                'unread_messages_count' => Conversation::unreadCountSubqueryFor($viewer),
                'has_unread_messages' => Conversation::unreadExistsSubqueryFor($viewer),
            ])->whereKey(1);
            $history = new MessageHistory(Conversation::findOrFail(1));
            $mid = 1100002;
            $cursor = gmdate('Y-m-d H:i:s', 1769904000 + 25000);
            $reads['before'] = $history->before($cursor, $mid)->latest()->orderByDesc('id')->limit(20);
            $reads['after'] = $history->after($cursor, $mid)->oldest()->orderBy('id')->limit(20);
            Fixture::check((clone $reads['before'])->pluck('id')->all() === range($mid - 1, $mid - 20)
                && (clone $reads['after'])->pluck('id')->all() === range($mid + 1, $mid + 20), 'Tied cursor drift');
            Fixture::check((clone $reads['history'])->pluck('id')->all() === range(1199500, 1199451)
                && (clone $reads['last_visible'])->firstOrFail()->getAttribute('wirechat_last_message_id') === 1199500, 'Hidden head drift');
        }
        $result = ['reads' => array_map(fn ($builder) => $this->run->read($builder, 5), $reads)];
        if ($large) {
            Fixture::check($result['reads']['unread']['result_digest'] === $result['reads']['unread_reference']['result_digest'], 'List unread drift');
        }
        $participants = fn () => $db->table(Wirechat::participantModelTable());
        $messages = fn () => $db->table(Wirechat::messageModelTable());
        $reactions = fn () => $db->table(Wirechat::messageReactionModelTable());
        $joins = fn () => $db->table(Wirechat::joinRequestModelTable());
        $writes = [
            'add_member' => fn () => $participants()->insert([
                'id' => 8 * $n, 'conversation_id' => 1, 'participantable_id' => 7 * $n,
                'participantable_type' => User::class, 'role' => 'participant',
            ]),
            'exit_member' => fn () => $participants()->where('id', 2 * $n + 1)->update(['exited_at' => Workload::AT]),
            'read_marker' => fn () => $participants()->where('id', 1)->update(['conversation_read_at' => Workload::AT, 'updated_at' => Workload::AT]),
            'message' => fn () => $messages()->insert(['id' => $n + 1, 'body' => 'sample', 'conversation_id' => 1, 'participant_id' => 1]),
            'touch' => fn () => $db->table(Wirechat::conversationModelTable())->where('id', 1)->update(['updated_at' => Workload::AT]),
            'submit_join' => fn () => $joins()->insert(['id' => 3 * $n, 'joinable_id' => 1, 'joinable_type' => Group::class, 'requester_id' => 10 * $n, 'requester_type' => User::class]),
            'review_join' => fn () => $joins()->where('id', 1)->update(['status' => 'accepted', 'reviewed_at' => Workload::AT]),
            'add_reaction' => fn () => $reactions()->insert(['id' => $n + 1, 'message_id' => 1, 'participant_id' => $n + 1, 'emoji' => '👍']),
            'replace_reaction' => fn () => $reactions()->where('id', 1)->update(['emoji' => '👍']),
            'remove_reaction' => fn () => $reactions()->where('id', 1)->delete(),
            'use_invite' => fn () => $db->table(Wirechat::inviteModelTable())->where('id', 1)->increment('usages', 1, ['last_used_at' => Workload::AT]),
            'message_request' => fn () => $db->table(Wirechat::messageRequestModelTable())->insert([
                'id' => 1, 'sender_id' => 1, 'sender_type' => User::class, 'recipient_id' => $n + 3, 'recipient_type' => User::class,
            ]),
            'delete_empty_member' => fn () => $participants()->where('id', 2 * $n + 1)->delete(),
            'delete_author' => fn () => $participants()->where('id', $n + 3)->delete(),
            'delete_conversation' => fn () => $db->table(Wirechat::conversationModelTable())->where('id', $n)->delete(),
        ];
        $result['writes'] = array_map(fn ($operation) => $this->run->write($operation, 7), $writes);

        return $result;
    }

    /** Exercise text, timestamps and actual constraint failures in disposable transactions. */
    public function dataTypes(int $n): array
    {
        $db = $this->run->db;
        $message = Wirechat::messageModelTable();
        $members = Wirechat::participantModelTable();
        $reactions = Wirechat::messageReactionModelTable();
        $invites = Wirechat::inviteModelTable();
        $text = "English Lietuvių Русский Polski العربية 中文 日本語 👩🏽‍💻 ❤️ e\u{0301} É AbC";
        $db->beginTransaction();
        try {
            $db->table($message)->where('id', 1)->update(['body' => $text, 'meta' => json_encode(['value' => $text], JSON_THROW_ON_ERROR)]);
            $row = $db->table($message)->where('id', 1)->firstOrFail();
            Fixture::check($row->body === $text && json_decode($row->meta, true)['value'] === $text, 'Unicode round trip');
            $m = Message::query()->withoutGlobalScopes()->findOrFail(1);
            $m->created_at = Carbon::parse('2026-03-01 12:00:00.654321');
            $modelTimestamp = $m->getAttributes()['created_at'];
            $db->table($message)->where('id', 1)->update(['created_at' => $m->created_at]);
            $db->table($members)->where('id', 1)->update(['participantable_id' => '00091234']);
            $answers = [
                'unicode_body_and_json' => true, 'model_timestamp' => $modelTimestamp,
                'persisted_timestamp' => $db->table($message)->where('id', 1)->value('created_at'),
                'numeric_string' => $db->table($members)->where('id', 1)->value('participantable_id'),
                'token_case_matches' => $db->table($invites)->where('token', 'TOKEN-1')->exists(),
                'morph_case_matches' => $db->table($members)->where('participantable_type', strtolower(User::class))->exists(),
                'emoji_variants_equal' => $db->table($reactions)->where('id', 1)->where('emoji', '❤')->exists(),
            ];
            $db->table($invites)->where('id', 1)->update(['token' => 'résumé']);
            $answers['accent_matches'] = $db->table($invites)->where('token', 'resume')->exists();
        } finally {
            $db->rollBack();
        }
        foreach ([
            'invalid_parent' => fn () => $db->table($message)->where('id', 1)->update(['participant_id' => 999999]),
            'duplicate_token' => fn () => $db->table($invites)->where('id', 2)->update(['token' => 'token-1']),
            'duplicate_participant' => fn () => $db->table($members)->where('id', $n + 1)->update(['participantable_id' => 1]),
            'duplicate_reaction' => fn () => $db->table($reactions)->where('id', 2)->update(['message_id' => 1, 'participant_id' => 1]),
        ] as $check => $operation) {
            $db->beginTransaction();
            try {
                $operation();
                throw new \RuntimeException('Expected integrity rejection: '.$check);
            } catch (QueryException $error) {
                Fixture::check(str_starts_with($error->errorInfo[0], '23'), 'Unexpected error on '.$check);
                $answers[$check] = $error->errorInfo[0];
            } finally {
                $db->rollBack();
            }
        }

        return $answers;
    }

    /** Separate opt-in CLI probe, deliberately last, outside the upgrade workflow. */
    public function morph(): array
    {
        $db = $this->run->db;
        $actions = Wirechat::actionModelTable();
        $attachments = Wirechat::attachmentModelTable();
        $db->table($attachments)->insert([
            'attachable_id' => 1, 'attachable_type' => Message::class,
            'file_path' => 'example', 'file_name' => 'note', 'original_name' => 'note',
            'url' => '/test', 'mime_type' => 'text/plain',
        ]);
        $capture = function () use ($db, $actions, $attachments) {
            $schema = $db->getSchemaBuilder();
            $state = [];
            foreach ([$actions => ['actionable_id', 'actor_id'], $attachments => ['attachable_id']] as $table => $ids) {
                $rows = hash_init('sha256');
                foreach ($db->table($table)->orderBy('id')->cursor() as $row) {
                    foreach ($ids as $key) {
                        $row->{$key} = (string) $row->{$key};
                    }
                    hash_update($rows, json_encode($row, JSON_THROW_ON_ERROR)."\n");
                }
                $state['rows'][$table] = $db->table($table)->count();
                $state['digests'][$table] = hash_final($rows);
                $state['indexes'][$table] = $schema->getIndexes($table);
                foreach ($schema->getColumns($table) as $column) {
                    if (in_array($column['name'], $ids, true)) {
                        $state['types'][$table.'.'.$column['name']] = $column['type'];
                    }
                    $state['nullable'][$table.'.'.$column['name']] = $column['nullable'];
                }
            }

            return $state;
        };
        $command = function (bool $dry) {
            $migration = new UpgradeMorphColumns;
            $migration->setLaravel(app());

            return (new CommandTester($migration))->execute($dry ? ['--dry-run' => true] : []);
        };
        $relations = function () {
            $reads = [
                'active' => fn () => Participant::query()->whereKey([1, 2])->count(),
                'history' => fn () => Message::query()->whereKey([1, 2])->count(),
                'attachment' => fn () => Message::query()->withoutGlobalScopes()->whereHas('attachment')->whereKey([1, 2])->count(),
                'last_message' => fn () => Conversation::query()->whereKey(1)->withLastMessageId()->firstOrFail()->getAttribute('wirechat_last_message_id'),
            ];
            $values = [];
            foreach ($reads as $name => $query) {
                try {
                    $values[$name] = $query();
                } catch (QueryException $error) {
                    $values[$name] = ['sqlstate' => $error->errorInfo[0]];
                }
            }

            return $values;
        };
        $before = $capture();
        $baseline = $relations();
        Fixture::check(! array_filter($baseline, 'is_array'), 'Morph baseline failed');
        Fixture::check($command(true) === 0 && $capture() === $before, 'Preview modified schema');
        $start = hrtime(true);
        $code = $command(false);
        $elapsed = Experiment::ms($start);
        $after = $capture();
        $final = $relations();
        Fixture::check($baseline === $final, 'Optional conversion broke relationship lookups');
        $unsupported = in_array($db->getDriverName(), ['sqlite', 'pgsql'], true);
        Fixture::check($code === ($unsupported ? 1 : 0)
            && ($unsupported ? $before === $after : count(array_diff_assoc($before['types'], $after['types'])) === 3)
            && array_diff_key($before, ['types' => true]) === array_diff_key($after, ['types' => true]),
            'Unexpected changes from optional morph conversion');
        Fixture::check($command(false) === $code && $capture() === $after, 'Repeat conversion changed schema');

        return [
            'preview_unchanged' => true, 'apply_status' => $code, 'apply_ms' => $elapsed, 'repeat_unchanged' => true,
            'before' => $before['types'], 'after' => $after['types'], 'rows' => $before['rows'],
            'logical_values_sha256' => $before['digests'], 'indexes_and_nullability_preserved' => true,
            'relation_probes' => ['before' => $baseline, 'after' => $final],
        ];
    }

    /** Full/filtered, prefix-only, expression and invisible keys must remain consumer owned. */
    public function ownership(): array
    {
        $db = $this->run->db;
        $schema = $db->getSchemaBuilder();
        $table = Wirechat::participantModelTable();
        $joins = Wirechat::joinRequestModelTable();
        $name = Wirechat::formatTableName('participants_active_idx');
        $other = Wirechat::formatTableName('join_requests_page_idx');
        $quoted = $db->getQueryGrammar()->wrapTable($joins);
        $migration = require array_values($this->run->additional)[0];
        $migration->down();
        $schema->table($joins, fn (Blueprint $t) => $t->index('status', $other));
        try {
            $migration->up();
            throw new \RuntimeException('Missed collision');
        } catch (\LogicException $ex) {
            Fixture::check(str_contains($ex->getMessage(), $other) && ! $schema->hasIndex($table, $name), 'Partial DDL on conflict');
        }
        $migration->down();
        Fixture::check($schema->hasIndex($joins, $other), 'Dropped a consumer index');
        $schema->table($joins, fn (Blueprint $t) => $t->dropIndex($other));
        $keys = '(joinable_id,joinable_type,status,created_at,id)';
        $cases = match ($db->getDriverName()) {
            'mysql' => [
                'invisible' => $keys.' invisible',
                'prefix' => '(joinable_id,joinable_type(10),status,created_at,id)',
            ],
            'mariadb' => [
                'ignored' => $keys.' ignored',
                'prefix' => '(joinable_id,joinable_type(10),status,created_at,id)',
            ],
            'pgsql' => [
                'partial' => $keys.' where id < 8',
                'expression' => '(joinable_id,lower(joinable_type),status,created_at,id)',
                'include' => '(joinable_id,joinable_type,status) include (created_at,id)',
                'null_order' => '(joinable_id,joinable_type,status,created_at nulls first,id)',
                'hash' => 'using hash (joinable_id)',
            ],
            'sqlite' => [
                'partial' => $keys.' where id < 8',
                'expression' => '(joinable_id,lower(joinable_type),status,created_at,id)',
            ],
            default => throw new \LogicException('Unrecognized fixture driver'),
        };
        $results = ['conflict' => 'stopped before DDL'];
        foreach ($cases as $case => $definition) {
            $db->statement("create index host_probe on {$quoted} {$definition}");
            $migration->up();
            Fixture::check($schema->hasIndex($joins, $other), 'Mistook '.$case.' for full path');
            $migration->down();
            Fixture::check($schema->hasIndex($joins, 'host_probe') && ! $schema->hasIndex($joins, $other), 'Wrong surviving index');
            $schema->table($joins, fn (Blueprint $t) => $t->dropIndex('host_probe'));
            $results[$case] = 'host preserved, package path added and removed';
        }
        if (in_array($db->getDriverName(), ['mysql', 'mariadb'], true)) {
            $schema->table($joins, fn (Blueprint $t) => $t->index(['joinable_id', 'joinable_type', 'status', 'created_at'], 'host_implicit'));
            $sql = "select id from {$quoted} force index (host_implicit)
                where joinable_id = ? and joinable_type = ? and status = ? order by created_at desc, id desc limit 6";
            $plan = $db->select('explain '.$sql, [1, Group::class, 'pending']);
            Fixture::check(! str_contains($plan[0]->Extra, 'filesort'), 'Implicit PK is not ordered');
            $migration->up();
            Fixture::check(! $schema->hasIndex($joins, $other), 'Duplicated InnoDB implicit PK suffix');
            $migration->down();
            Fixture::check($schema->hasIndex($joins, 'host_implicit'), 'Lost host lookup');
            $schema->table($joins, fn (Blueprint $t) => $t->dropIndex('host_implicit'));
            $results['implicit_primary'] = $plan;
        }
        $migration->up();
        $schema->table($joins, fn (Blueprint $t) => $t->dropIndex($other));
        $migration->up();
        Fixture::check($schema->hasIndex($table, $name) && $schema->hasIndex($joins, $other), 'Partial retry failed');
        $results['partial_completion'] = 'reapplied missing index';

        return $results;
    }

    /** A second, partial installation with both prefixes and a qualified table name. */
    public function namespaceCycle(): array
    {
        $db = $this->run->db;
        $schema = $db->getSchemaBuilder();
        $driver = $db->getDriverName();
        $prefix = Wirechat::tablePrefix();
        $original = $db->getTablePrefix();
        if ($driver === 'pgsql') {
            $db->statement('create schema host_checks');
        } elseif ($driver === 'sqlite') {
            $db->statement("attach database ':memory:' as host_checks");
        }
        $namespace = in_array($driver, ['mysql', 'mariadb'], true) ? $schema->getCurrentSchemaName() : 'host_checks';

        try {
            $db->setTablePrefix('host_');
            config(['wirechat.table_prefix' => $namespace.'.tenant_'.str_repeat('p', 36).'_']);
            Wirechat::resetTableNameCache();
            $members = Wirechat::participantModelTable();
            $reviews = Wirechat::joinRequestModelTable();
            $schema->create($members, function (Blueprint $t) {
                $t->id();
                $t->uuid('conversation_id');
                $t->timestamp('exited_at')->nullable();
            });
            $schema->create($reviews, function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('joinable_id');
                $t->string('joinable_type');
                $t->string('status');
                $t->timestamps();
            });
            $migration = require array_values($this->run->additional)[0];
            $names = fn () => array_merge($schema->getIndexListing($members), $schema->getIndexListing($reviews));
            $old = $names();
            $migration->up();
            $added = array_values(array_diff($names(), $old));
            Fixture::check(count(array_unique($added)) === 2 && max(array_map(strlen(...), $added)) <= 63, 'Identifier collision');
            $migration->down();
            Fixture::check($names() === $old, 'Incorrect schema on reversal');
            $migration->up();
            Fixture::check($added === array_values(array_diff($names(), $old)), 'Unstable names');

            return ['namespace' => $namespace, 'physical_lengths' => [strlen(explode('.', $members)[1]) + 5, strlen(explode('.', $reviews)[1]) + 5],
                'indexes' => $added, 'rollback_and_repeat' => true];
        } finally {
            config(['wirechat.table_prefix' => $prefix]);
            Wirechat::resetTableNameCache();
            $db->setTablePrefix($original);
        }
    }
}
