<?php

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\DB;
use Wirechat\Wirechat\Enums\Actions;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Scopes\WithoutRemovedMessages;
use Wirechat\Wirechat\Tests\TestCase;

abstract class BenchCase extends TestCase
{
    protected function defineEnvironment($app)
    {
        parent::defineEnvironment($app);
        $app['config']->set('database.connections.testbench.database', getenv('BENCH_DB') ?: ':memory:');
    }

    // The file is reused between runs.
    protected function defineDatabaseMigrations()
    {
        if (! getenv('BENCH_REUSE')) {
            // Not loadMigrationsFrom(): that rolls back after the test.
            foreach (['database/app-migrations', 'database/migrations'] as $path) {
                $this->artisan('migrate', ['--path' => dirname(__DIR__, 2).'/'.$path, '--realpath' => true])->run();
            }
        }
    }
}

/** Ceiling: no visibility filtering at all. */
class NoScope implements Scope
{
    public function apply(Builder $builder, Model $model) {}
}

/** Only the "delete for me" part of the scope. */
class ActionsOnlyScope implements Scope
{
    public function apply(Builder $builder, Model $model)
    {
        $inner = clone $builder;
        (new WithoutRemovedMessages)->apply($inner, $model);
        $base = $inner->getQuery();
        $last = array_pop($base->wheres);
        array_splice($base->bindings['where'], -count($last['query']->getRawBindings()['where']));
        $builder->setQuery($base);
    }
}

/**
 * Candidate: the sender hop without the conversations table in between.
 * Same global scopes on both participant rows (the viewer one is aliased).
 */
class NoConversationHopScope implements Scope
{
    public function apply(Builder $builder, Model $model)
    {
        (new ActionsOnlyScope)->apply($builder, $model);
        $user = auth()->user();
        $messages = Wirechat::messageModelTable();
        $participants = Wirechat::participantModelTable();
        $builder->where(function (Builder $visibility) use ($user, $messages, $participants) {
            $visibility->whereExists(function ($q) use ($user, $messages, $participants) {
                $q->selectRaw('1')->from("$participants as sender")
                    ->join("$participants as viewer", 'viewer.conversation_id', '=', 'sender.conversation_id')
                    ->whereColumn('sender.id', "$messages.participant_id")
                    ->where('viewer.participantable_id', $user->getKey())
                    ->where('viewer.participantable_type', $user->getMorphClass());
                foreach (['sender', 'viewer'] as $alias) {
                    $q->whereNull("$alias.exited_at")->whereNotExists(fn ($a) => $a->selectRaw('1')->from(Wirechat::actionModelTable())
                        ->whereColumn('actionable_id', "$alias.id")->where('actionable_type', Wirechat::participantModel()->getMorphClass())
                        ->where('type', Actions::REMOVED_BY_ADMIN));
                }
                $q->where(fn ($d) => $d->where(fn ($n) => $n->whereNull('viewer.conversation_cleared_at')->whereNull('viewer.conversation_deleted_at'))
                    ->orWhereColumn("$messages.created_at", '>', 'viewer.conversation_cleared_at')
                    ->orWhereColumn("$messages.created_at", '>', 'viewer.conversation_deleted_at'));
            })->orWhereHas('conversation.messageRequests', fn (Builder $q) => $q->pending()->whereRecipient($user));
        });
    }
}

/**
 * NOT equivalent, lower bound only: the viewer row is matched on
 * messages.conversation_id and the sender row is not looked at.
 */
class DirectConversationScope implements Scope
{
    public function apply(Builder $builder, Model $model)
    {
        (new ActionsOnlyScope)->apply($builder, $model);
        $user = auth()->user();
        $messages = Wirechat::messageModelTable();
        $participants = Wirechat::participantModelTable();
        $builder->where(function (Builder $visibility) use ($user, $messages, $participants) {
            $visibility->whereExists(function ($q) use ($user, $messages, $participants) {
                $q->selectRaw('1')->from($participants)
                    ->whereColumn("$participants.conversation_id", "$messages.conversation_id")
                    ->where('participantable_id', $user->getKey())->where('participantable_type', $user->getMorphClass())
                    ->whereNull('exited_at')
                    ->where(fn ($d) => $d->where(fn ($n) => $n->whereNull('conversation_cleared_at')->whereNull('conversation_deleted_at'))
                        ->orWhereColumn("$messages.created_at", '>', 'conversation_cleared_at')
                        ->orWhereColumn("$messages.created_at", '>', 'conversation_deleted_at'));
            })->orWhereHas('conversation.messageRequests', fn (Builder $q) => $q->pending()->whereRecipient($user));
        });
    }
}

function useScope(string $class): void
{
    Wirechat::messageModelClass()::addGlobalScope(WithoutRemovedMessages::class, new $class);
}

const ME = 1;

/** 150 private chats and 20 groups of "me" among 2000 conversations. */
function benchSeed(int $messages): void
{
    mt_srand(7);
    $p = Wirechat::participantModelTable();
    $userType = (new User)->getMorphClass();
    $now = '2026-06-01 00:00:00';
    $at = fn (int $s) => date('Y-m-d H:i:s', strtotime('2026-01-01 00:00:00 UTC') + $s);

    DB::transaction(function () use ($messages, $p, $userType, $now, $at) {
        $users = [];
        foreach (range(1, 1000) as $i) {
            $users[] = ['id' => $i, 'name' => "User $i", 'email' => "u$i@example.test", 'password' => 'x', 'email_verified_at' => $now, 'created_at' => $now, 'updated_at' => $now];
        }
        foreach (array_chunk($users, 500) as $chunk) {
            DB::table('users')->insert($chunk);
        }

        $members = [];
        $pid = 0;
        foreach (range(1, 2000) as $c) {
            $group = $c % 100 === 0;
            DB::table(Wirechat::conversationModelTable())->insert(['id' => $c, 'type' => $group ? 'group' : 'private', 'created_at' => $now, 'updated_at' => $at($c * 100)]);
            $mine = $c <= 150 || $group;
            $ids = $mine ? [ME] : [2 + $c % 990];
            $count = $group ? 30 : 2;
            while (count($ids) < $count) {
                $ids[] = 2 + (($c * 7 + count($ids) * 13) % 990);
                $ids = array_values(array_unique($ids));
            }
            foreach ($ids as $u) {
                $pid++;
                $row = ['id' => $pid, 'conversation_id' => $c, 'role' => 'participant', 'participantable_id' => $u, 'participantable_type' => $userType,
                    'conversation_read_at' => $at(mt_rand(0, $messages * 60)), 'created_at' => $now, 'updated_at' => $now,
                    'conversation_cleared_at' => null, 'conversation_deleted_at' => null];
                if ($u === ME && $c % 10 === 3) {
                    $row['conversation_cleared_at'] = $at($messages * 20);
                }
                if ($u === ME && $c % 25 === 4) {
                    $row['conversation_deleted_at'] = $at($messages * 10);
                }
                DB::table($p)->insert($row);
                $members[$c][] = $pid;
            }
        }

        // Conversation 1 is long: a tenth of all messages.
        $rows = $actions = [];
        $participantType = Wirechat::participantModel()->getMorphClass();
        $messageType = Wirechat::messageModel()->getMorphClass();
        foreach (range(1, $messages) as $m) {
            $c = $m % 10 === 0 ? 1 : 1 + mt_rand(0, 1999);
            $rows[] = ['id' => $m, 'conversation_id' => $c, 'participant_id' => $members[$c][mt_rand(0, count($members[$c]) - 1)], 'body' => "message $m",
                'type' => 'text', 'created_at' => $at($m * 60), 'updated_at' => $at($m * 60)];
            if ($m % 20 === 0) {
                // "Delete for me" rows of the sender side or of me.
                $actions[] = ['actionable_id' => $m, 'actionable_type' => $messageType, 'actor_id' => $members[$c][mt_rand(0, 1)], 'actor_type' => $participantType, 'type' => 'delete', 'created_at' => $now, 'updated_at' => $now];
            }
            if (count($rows) === 500) {
                DB::table(Wirechat::messageModelTable())->insert($rows);
                $rows = [];
            }
            if (count($actions) === 500) {
                DB::table(Wirechat::actionModelTable())->insert($actions);
                $actions = [];
            }
        }
        DB::table(Wirechat::messageModelTable())->insert($rows ?: []);
        DB::table(Wirechat::actionModelTable())->insert($actions ?: []);

        foreach (range(1, 40) as $i) {
            DB::table(Wirechat::messageRequestModelTable())->insert(['conversation_id' => $i * 3, 'sender_id' => 2 + $i, 'sender_type' => $userType,
                'recipient_id' => ME, 'recipient_type' => $userType, 'status' => $i % 4 ? 'accepted' : 'pending', 'created_at' => $now, 'updated_at' => $now]);
        }
    });
}
