<?php

namespace Wirechat\Wirechat\Tests\Performance;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use LogicException;
use Wirechat\Wirechat\Enums\Actions;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Group\Join\Requests;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Members;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\PastMembers;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Queries\MessageHistory;
use Wirechat\Wirechat\Support\InviteLookups;
use Wirechat\Wirechat\Tests\TestCase;

/** Run by file path. No application DSN is used, even for the socket-only probes. */
class EngineReadTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $config = $app['config'];
        $config->set('wirechat.table_prefix', 'chat_');
        $config->set('wirechat.uses_uuid_for_conversations', getenv('WIRECHAT_ORM_KEY') === 'uuid');
        $config->set('database.connections.testbench.prefix', getenv('WIRECHAT_ORM_PREFIX') === '1' ? 'host_' : '');
        $driver = getenv('WIRECHAT_ORM_ENGINE') ?: 'sqlite';
        if ($driver === 'sqlite') {
            return;
        }
        $root = realpath((string) getenv('WIRECHAT_ORM_ROOT'));
        $name = getenv('WIRECHAT_ORM_DATABASE');
        if (! in_array($driver, ['mariadb', 'pgsql', 'mysql'], true)
            || ! $root || ! preg_match('#^/(?:private/)?tmp/wc-orm-[a-zA-Z0-9]+$#D', $root)
            || ! $name || ! preg_match('/^wc_orm_[a-z0-9]{16}$/D', $name)
            || ! is_file("$root/$name") || (fileperms($root) & 077) !== 0) {
            throw new LogicException('Expected an empty private database created by the ORM runner.');
        }

        $config->set('database.connections.testbench', [
            'driver' => $driver,
            'database' => $name,
            'username' => getenv('WIRECHAT_ORM_USER'),
            'password' => '',
            'prefix' => $config->get('database.connections.testbench.prefix'),
        ] + ($driver === 'pgsql' ? [
            'host' => $root, 'port' => 5432, 'charset' => 'utf8', 'timezone' => 'UTC',
        ] : [
            'host' => 'localhost', 'unix_socket' => "$root/server.sock", 'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci', 'strict' => true, 'timezone' => '+00:00',
        ]));
    }

    protected function defineDatabaseMigrations(): void
    {
        $db = DB::connection();
        if (! app()->environment('testing') || $db->getName() !== 'testbench'
            || config('cache.default') !== 'array' || config('mail.default') !== 'array'
            || config('queue.default') !== 'sync' || config('session.driver') !== 'array'
            || config('broadcasting.default') !== 'null' || ! str_starts_with(storage_path(), dirname(__DIR__, 2).'/vendor/')) {
            throw new LogicException('Testbench isolation failed.');
        }
        if ($db->getDriverName() === 'sqlite') {
            $this->assertSame(':memory:', $db->getDatabaseName());
        } else {
            $settings = $db->getDriverName() === 'pgsql'
                ? $db->selectOne("select current_database() as db, current_setting('data_directory') as dir, current_setting('listen_addresses') = '' as local_only")
                : $db->selectOne('select database() as db, @@datadir as dir, @@skip_networking as local_only');
            $this->assertEquals(1, (int) $settings->local_only);
            $this->assertSame(getenv('WIRECHAT_ORM_DATABASE'), $settings->db);
            $this->assertSame(realpath(getenv('WIRECHAT_ORM_ROOT')).'/data', realpath($settings->dir));
        }
        $schema = $db->getSchemaBuilder();
        $this->assertSame([], $schema->getTables($schema->getCurrentSchemaName()));
        parent::defineDatabaseMigrations();
    }

    public function test_ordering_unread_visibility_search_and_membership(): void
    {
        Queue::fake();
        Storage::fake(Wirechat::storage()->disk());
        $original = Relation::morphMap();
        Relation::morphMap(['member' => User::class, 'staff' => Admin::class, 'author' => Participant::class, 'post' => Message::class]);
        Carbon::setTestNow('2026-06-30 12:00:00');
        try {
            $this->exerciseQueries();
        } finally {
            Relation::morphMap($original, false);
            Carbon::setTestNow();
        }
    }

    private function exerciseQueries(): void
    {
        $db = DB::connection();
        $pg = $db->getDriverName() === 'pgsql';
        $sqlite = $db->getDriverName() === 'sqlite';
        $settings = $sqlite ? ['timezone' => config('app.timezone')] : (array) $db->selectOne($pg
            ? "select current_setting('TimeZone') as timezone, current_setting('transaction_isolation') as isolation"
            : 'select @@sql_mode as sql_mode, @@time_zone as timezone');
        if ($db->getDriverName() === 'mariadb') {
            $settings += (array) $db->selectOne('select @@tx_isolation as isolation_level, @@innodb_snapshot_isolation as snapshot_isolation');
        }
        if ($db->getDriverName() === 'mysql') {
            $settings['isolation'] = $db->scalar('select @@transaction_isolation');
        }
        $me = User::factory()->create();
        $writer = Admin::factory()->create(['id' => $me->id, 'name' => 'Á_0%!']);
        $group = $me->createGroup('Group');
        $this->assertSame(config('wirechat.uses_uuid_for_conversations'), Str::isUuid((string) $group->id));
        $peer = $group->addParticipant($writer);
        $reader = $group->participant($me);
        $reader->update(['conversation_read_at' => now()->subMinutes(2)]);
        $this->actingAs($me);
        $ids = [];
        for ($i = 1; $i <= 24; $i++) {
            $post = $group->messages()->forceCreate([
                'participant_id' => $peer->id, 'body' => "Post $i",
                'created_at' => $i === 24 ? now()->subDay() : now()->subSeconds(23 - $i),
            ]);
            $ids[$i] = $post->id;
        }
        $group->messages()->findOrFail($ids[23])->deleteFor($me);
        $group->messages()->findOrFail($ids[22])->delete();
        $this->assertSame(21, $group->getUnreadCountFor($me));
        $this->assertSame(21, Conversation::getTotalUnreadCountFor($me));
        $this->assertSame($ids[21], $group->fresh()->lastMessage->id);
        $this->assertSame($ids[21], Conversation::with('lastMessage')->findOrFail($group->id)->lastMessage->id);
        $list = Conversation::query()->whereHasParticipant($me->getKey(), $me->getMorphClass())
            ->withLastMessageId()->withUnreadCountFor($me)->withUnreadExistsFor($me)->whereKey($group->id);
        $items = $list->get();
        Conversation::loadListPreviews($items);
        $item = $items->sole();
        $this->assertSame($ids[21], $item->lastMessage->id);
        $this->assertTrue($item->lastMessage->sendable->is($writer));
        $this->assertSame(21, (int) $item->unread_messages_count);
        $this->assertSame(1, (int) $item->has_unread_messages);
        $this->exerciseReadMarkers($group, $me, $reader);
        $status = $item->lastMessage->setRelation('conversation', $group->fresh(['participants']));
        $this->assertFalse($status->readBy($me));
        $pages = new MessageHistory($group);
        $cutoff = now()->subSeconds(12);
        $history = $pages->before($cutoff, $ids[11])->latest()->latest('id')->limit(10);
        $this->assertSame(range(10, 1), $history->get()->modelKeys());
        // Post 24 was imported with an earlier timestamp. Posts 22 and 23
        // are invisible to this reader and must stay out of both newer pages.
        $this->assertSame([...range(10, 1), $ids[24]], $pages->olderPage($cutoff, $ids[11], 12)->modelKeys());
        $this->assertSame(range(12, 21), $pages->newerPage($cutoff, $ids[11], 12)->modelKeys());
        $this->assertSame(range(11, 21), $pages->newerPage($cutoff, $ids[11], 12, inclusive: true)->modelKeys());

        $plans = [];
        foreach (['list' => $list, 'history' => $history] as $operation => $query) {
            $select = $query->toBase();
            $plans[$operation] = $this->plan($db, $select->toSql(), $select->getBindings());
        }

        testPanelProvider()->searchableAttributes(['name'])->unreadIndicator(true, 'count');
        $private = $me->createConversationWith($writer, 'Private');
        $this->assertTrue($private->peerParticipant($me)->participantable->is($writer));
        Livewire::test(Chats::class)->assertSee('Post 21')->assertDontSee('Post 23')
            ->set('search', 'Á_0%!')->assertSee('Private')->assertSee('Post 21')
            ->set('search', 'Á_0%!!')->assertSet('conversationIds', []);
        $direct = Livewire::test(Chat::class, ['conversation' => $private->id])->assertSee('Private');
        $sender = $direct->get('loadedMessages')->collapse()->sole()->participant;
        $this->assertTrue($sender->participantable->is($me));
        $direct->call('$refresh')->assertSee('Private');
        Livewire::test(Chat::class, ['conversation' => $group->id])->call('loadOlder')
            ->assertSee('Post 2')->assertDontSee('Post 23');
        $this->assertSame(0, $group->fresh()->getUnreadCountFor($me));
        $this->assertTrue($status->readBy($me));
        $reader->update(['conversation_cleared_at' => now()->subSeconds(3)]);
        $this->assertSame([$ids[21]], $group->messages()->get()->modelKeys());
        $this->actingAs($writer);
        $this->assertSame(23, $group->messages()->count());
        $this->actingAs($me);
        $this->exerciseGroupQueries($group, $me);
        $panel = testPanelProvider()->messageRequests();
        $listComponent = new Chats;
        $listComponent->initializePanel($panel->getId());
        $outgoing = $me->sendMessageRequestTo(User::factory()->create());
        $incoming = User::factory()->create()->sendMessageRequestTo($me);
        $this->assertSame(2, $listComponent->pendingMessageRequestsCount());
        $action = ['actor_type' => $me->getMorphClass(), 'actor_id' => $me->getKey(), 'type' => Actions::ARCHIVE];
        $uuid = Str::isUuid((string) $incoming->getKey());
        $unrelated = Wirechat::actionModelClass()::create($action + [
            'actionable_id' => $uuid ? (int) substr($incoming->getKey(), 0, 8) : $outgoing->getKey(),
            'actionable_type' => $incoming->getMorphClass(),
        ]);
        $matching = ! $uuid || $db->getDriverName() === 'sqlite' ? $incoming->actions()->create($action) : null;
        $incoming->dismissMessageRequestFor($me, $me);
        $this->assertModelMissing($incoming);
        $this->assertModelExists($unrelated);
        if ($matching) {
            $this->assertModelMissing($matching);
        }
        $this->assertSame(1, $listComponent->pendingMessageRequestsCount());
        $this->assertTrue($outgoing->fresh()->hasPendingMessageRequestFrom($me));

        if ($out = getenv('WIRECHAT_ORM_OUT')) {
            $summary = [
                'driver' => $db->getDriverName(), 'version' => $db->getServerVersion(),
                'key' => $group->getKeyType(), 'package_prefix' => Wirechat::tablePrefix(),
                'connection_prefix' => $db->getTablePrefix(), 'settings' => $settings, 'plans' => $plans,
            ];
            file_put_contents($out, json_encode($summary, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT)."\n");
        }
    }

    private function exerciseReadMarkers(Conversation $conversation, User $viewer, Participant $reader): void
    {
        $original = $reader->conversation_read_at;
        $check = function (User $account, int $expected) use ($conversation): void {
            $row = Conversation::query()->select('id')->whereKey($conversation->getKey())
                ->withUnreadCountFor($account, 'pending_count')
                ->withUnreadExistsFor($account, 'has_pending')->sole();

            $this->assertSame($expected, $row->getUnreadCountFor($account));
            $this->assertSame($expected, (int) $row->pending_count);
            $this->assertSame($expected > 0 ? 1 : null, $row->has_pending === null ? null : (int) $row->has_pending);
        };

        try {
            // A null marker includes the old import. Post 20 is exactly at
            // the next marker and only post 21 remains visible after it.
            $reader->update(['conversation_read_at' => null]);
            $check($viewer, 22);
            $reader->update(['conversation_read_at' => now()->subSeconds(3)]);
            $check($viewer, 1);
            $reader->update(['conversation_read_at' => now()]);
            $check($viewer, 0);

            $outsider = User::factory()->create();
            $this->actingAs($outsider);
            $check($outsider, 0);
        } finally {
            $this->actingAs($viewer);
            $reader->update(['conversation_read_at' => $original]);
        }
    }

    private function exerciseGroupQueries(Conversation $conversation, User $me): void
    {
        $panel = testPanelProvider()->groupInvitations()->registerRoutes(true);
        $group = $conversation->group;
        $group->forceFill(['admins_must_approve_new_members' => true])->save();
        $this->assertSame([0, 0], $group->pendingJoinRequestSummary());
        foreach (User::factory(6)->create() as $candidate) {
            $group->requestToJoin($candidate);
        }
        $this->assertSame([6, 6], $group->pendingJoinRequestSummary());
        Livewire::test(Requests::class, ['conversation' => $conversation])->assertSet('hasMoreRequests', true)
            ->call('loadMore')->assertCount('loadedRequestIds', 6)->assertSet('hasMoreRequests', false);

        $accounts = User::factory(12)->create();
        foreach ($accounts as $account) {
            $conversation->addParticipant($account)->update(['exited_at' => now()]);
        }
        $past = Livewire::test(PastMembers::class, ['conversation' => $conversation])->assertCount('pastMembers', 10);
        $returning = $past->get('pastMembers')->first();
        $returning->update(['exited_at' => null]);
        $past->call('loadMore')->assertCount('pastMembers', 11)->assertSet('canLoadMore', false);
        $this->assertNotContains($returning->id, $past->get('pastMembers')->modelKeys());

        $members = Livewire::test(Members::class, ['conversation' => $conversation->fresh()]);
        $visible = $members->get('participants')->modelKeys();
        $this->assertContains($returning->id, $visible);
        $members->call('$refresh')->assertOk();
        $this->assertSame($visible, $members->get('participants')->modelKeys());
        $returning->update(['exited_at' => now()]);
        $members->call('$refresh')->assertCount('participants', count($visible) - 1);
        $this->assertNotContains($returning->id, $members->get('participants')->modelKeys());

        $link = $group->inviteLinks()->create([
            'panel_id' => $panel->getId(), 'token' => 'Aa'.Str::random(30),
            'created_by_id' => $me->id, 'created_by_type' => $me->getMorphClass(),
        ]);
        $lookups = app(InviteLookups::class);
        $variant = strtolower($link->token);
        $lookups->loadPreviews($panel, [$link->token, $variant, 'missing']);
        $prefix = $panel->getId().':';
        $this->assertSame($link->token, $lookups->previews[$prefix.$link->token]['token']);
        $this->assertSame($group->inviteLinks()->where('token', $variant)->value('token'),
            $lookups->previews[$prefix.$variant]['token'] ?? null);
        $this->assertNull($lookups->previews[$prefix.'missing']);
    }

    private function plan(Connection $db, string $sql, array $bindings): array
    {
        $this->assertStringStartsWith('select ', $sql);

        return match ($db->getDriverName()) {
            'sqlite' => array_column($db->select('explain query plan '.$sql, $bindings), 'detail'),
            'pgsql' => $this->planNodes(json_decode($db->scalar('explain (analyze, buffers, format json) '.$sql, $bindings), true, flags: JSON_THROW_ON_ERROR)),
            'mariadb' => $this->planNodes(json_decode($db->scalar('analyze format=json '.$sql, $bindings), true, flags: JSON_THROW_ON_ERROR)),
            'mysql' => [
                'estimated' => $this->planNodes(json_decode($db->scalar('explain format=json '.$sql, $bindings), true, flags: JSON_THROW_ON_ERROR)),
                'executed' => $this->executionStats($db->scalar('explain analyze '.$sql, $bindings)),
            ],
        };
    }

    private function executionStats(string $plan): array
    {
        preg_match_all('/actual time=[\d.e+-]+\.\.[\d.e+-]+ rows=[\d.e+-]+ loops=\d+/', $plan, $stats);
        $this->assertNotEmpty($stats[0]);

        return $stats[0];
    }

    /** Keep operations, indexes and numerical evidence only. Plans can include literal bindings. */
    private function planNodes(array $root): array
    {
        $nodes = [];
        $fields = ['Node Type', 'Relation Name', 'Index Name', 'Join Type', 'Actual Rows', 'Actual Loops',
            'Rows Removed by Filter', 'Shared Hit Blocks', 'Plan Rows', 'Execution Time',
            'table_name', 'access_type', 'key', 'rows', 'r_rows', 'r_loops', 'r_filtered', 'r_total_time_ms'];
        $node = array_intersect_key($root, array_flip($fields));
        if ($node !== []) {
            $nodes[] = $node;
        }
        foreach ($root as $child) {
            if (is_array($child)) {
                array_push($nodes, ...$this->planNodes($child));
            }
        }

        return $nodes;
    }
}
