<?php

namespace Wirechat\Wirechat\Tests\Performance\Phase07;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Tests\Performance\Schema\Fixture;

/** Native SELECT plans and transactional writes. All results kept in memory contain generated fixture values only. */
final readonly class NativeWorkload
{
    public function __construct(private Experiment $run) {}

    public function sample(int $n): array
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
        $result = ['reads' => array_map(fn ($builder) => $this->run->read($builder, 5), $reads)];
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
    public function dataTypes(): array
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
            $row = $db->table($message)->find(1);
            Fixture::check($row->body === $text && json_decode($row->meta, true)['value'] === $text, 'Unicode round trip');
            $m = Message::query()->withoutGlobalScopes()->findOrFail(1);
            $m->created_at = Carbon::parse('2026-03-01 12:00:00.654321');
            $modelTimestamp = $m->getAttributes()['created_at'];
            $db->table($message)->where('id', 1)->update(['created_at' => $m->created_at]);
            $db->table($members)->where('id', 1)->update(['participantable_id' => '0001234']);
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
            'duplicate_participant' => fn () => $db->table($members)->where('id', 1001)->update(['participantable_id' => 1]),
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
                'hash' => 'using hash (joinable_id)',
            ],
            'sqlite' => [
                'partial' => $keys.' where id < 8',
                'expression' => '(joinable_id,lower(joinable_type),status,created_at,id)',
            ],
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
        $migration->up();
        $schema->table($joins, fn (Blueprint $t) => $t->dropIndex($other));
        $migration->up();
        Fixture::check($schema->hasIndex($table, $name) && $schema->hasIndex($joins, $other), 'Partial retry failed');
        $results['partial_completion'] = 'reapplied missing index';

        return $results;
    }
}
