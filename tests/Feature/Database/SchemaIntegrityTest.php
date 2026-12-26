<?php

namespace Wirechat\Wirechat\Tests\Feature\Database;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Wirechat\Wirechat\Enums\Actions;
use Wirechat\Wirechat\Enums\MessageRequestStatus;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Support\Thumbnails;
use Wirechat\Wirechat\Tests\Support\SchemaIntegrity;
use Wirechat\Wirechat\Tests\TestCase;

final class IntegrityAttachment extends Attachment
{
    public function getTable(): string
    {
        return Wirechat::formatTableName('media');
    }
}

final class SchemaIntegrityTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        // SQLite ignores changes to foreign_keys inside a transaction.
        $app['config']->set('database.connections.testbench.foreign_key_constraints', true);
        $app['config']->set('database.connections.testbench.prefix', 'host_');
        $app['config']->set('wirechat.table_prefix', 'audit_');
        $app['config']->set('wirechat.models.attachment', IntegrityAttachment::class);
        $app['config']->set('wirechat.storage.disk', 'integrity_'.getmypid());
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->assertSame(1, DB::scalar('pragma foreign_keys'));

        parent::defineDatabaseMigrations();
    }

    public function test_all_seven_keys_reject_missing_parents_and_an_in_use_conversation_cannot_be_rekeyed(): void
    {
        Wirechat::getPanel('test')->messageRequests();
        [$sender, $peer] = User::factory(2)->create()->all();
        $chat = $sender->sendMessageRequestTo($peer);
        $member = $chat->participant($sender);
        $message = $sender->sendMessageTo($chat, 'Sample');
        $reaction = $message->reactions()->create(['participant_id' => $member->id, 'emoji' => '👍']);
        $request = $chat->messageRequests()->sole();

        foreach ([
            [$member, 'conversation_id'], [$message, 'participant_id'], [$message, 'conversation_id'],
            [$message, 'reply_id'], [$reaction, 'message_id'], [$reaction, 'participant_id'],
            [$request, 'conversation_id'],
        ] as [$row, $column]) {
            $this->assertRejectedInsert($row, [$column => 999], 'FOREIGN KEY');
        }

        $reaction->delete();
        $this->assertModelExists($message);
        $this->assertModelExists($member);
        $this->assertIntegrity();

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('FOREIGN KEY constraint failed');
        DB::table($chat->getTable())->where('id', $chat->id)->update(['id' => 999]);
    }

    public function test_cascades_and_null_references_roll_back_with_the_parent_delete(): void
    {
        [$sender, $peer] = User::factory(2)->create()->all();
        $chat = $sender->createConversationWith($peer);
        $parent = $sender->sendMessageTo($chat, 'Parent');
        $reply = $peer->sendMessageTo($chat, 'Reply');
        $reply->update(['reply_id' => $parent->id]);
        $parent->reactions()->create(['participant_id' => $reply->participant_id, 'emoji' => '👍']);
        $reply->reactions()->create(['participant_id' => $parent->participant_id, 'emoji' => '❤️']);
        // A host may retain reviewed requests. The ordinary accept workflow removes them.
        $request = $chat->messageRequests()->create([
            'sender_id' => $sender->id, 'sender_type' => $sender->getMorphClass(),
            'recipient_id' => $peer->id, 'recipient_type' => $peer->getMorphClass(),
            'status' => MessageRequestStatus::ACCEPTED,
        ]);

        DB::beginTransaction();
        try {
            DB::table(Wirechat::participantModelTable())->where('id', $parent->participant_id)->delete();
            $this->assertModelMissing($parent);
            $this->assertDatabaseHas($reply->getTable(), ['id' => $reply->id, 'reply_id' => null]);
            $this->assertDatabaseCount(Wirechat::messageReactionModelTable(), 0);
            $this->assertSame([], DB::select('pragma foreign_key_check'));
        } finally {
            DB::rollBack();
        }

        $this->assertModelExists($parent);
        $this->assertSame($parent->id, $reply->fresh()->reply_id);
        $this->assertDatabaseCount(Wirechat::messageReactionModelTable(), 2);

        DB::table($chat->getTable())->where('id', $chat->id)->delete();
        $this->assertDatabaseCount(Wirechat::participantModelTable(), 0);
        $this->assertDatabaseCount(Wirechat::messageModelTable(), 0);
        $this->assertDatabaseCount(Wirechat::messageReactionModelTable(), 0);
        $this->assertDatabaseHas($request->getTable(), [
            'id' => $request->id, 'conversation_id' => null, 'status' => MessageRequestStatus::ACCEPTED->value,
        ]);
        $this->assertIntegrity();
    }

    public function test_identity_keys_include_type_and_remain_unique_after_exit_or_revocation(): void
    {
        $owner = User::factory()->create();
        $admin = Admin::factory()->create(['id' => $owner->id]);
        $chat = $owner->createGroup('Membership');
        $member = $chat->addParticipant($admin);
        $message = $owner->sendMessageTo($chat, 'Test');
        $reaction = $message->reactions()->create(['participant_id' => $member->id, 'emoji' => '❤️']);
        $invite = $chat->group->inviteLinks()->create(['panel_id' => 'test', 'token' => 'fixture']);
        $invite->revoke();

        foreach ([$owner, $admin] as $actor) {
            $setting = Wirechat::settingModel(['owner_id' => $actor->id, 'owner_type' => $actor->getMorphClass()]);
            $setting->save();
            $this->assertRejectedInsert($setting, [], 'UNIQUE');
        }
        $this->assertDatabaseCount(Wirechat::settingModelTable(), 2);

        $member->exitConversation();
        $this->assertRejectedInsert($member, ['exited_at' => null], 'UNIQUE');
        $this->assertRejectedInsert($invite, ['panel_id' => 'another'], 'UNIQUE');
        $this->assertRejectedInsert($reaction, ['emoji' => '❤'], 'UNIQUE');

        $this->assertSame($member->id, $chat->join($admin)->id);
        $this->assertSame('❤️', $reaction->fresh()->emoji);
        $this->assertIntegrity();
    }

    public function test_user_visibility_and_soft_deletion_do_not_trigger_physical_cascades(): void
    {
        [$sender, $peer] = User::factory(2)->create()->all();
        $chat = $sender->createConversationWith($peer);
        $parent = $sender->sendMessageTo($chat, 'Parent');
        $reply = $peer->sendMessageTo($chat, 'Reply');
        $reply->update(['reply_id' => $parent->id]);
        $reaction = $parent->reactions()->create(['participant_id' => $reply->participant_id, 'emoji' => '👍']);

        $parent->deleteFor($peer);
        $this->actingAs($peer);
        $this->assertFalse($chat->messages()->whereKey($parent)->exists());
        $this->actingAs($sender);
        $this->assertTrue($chat->messages()->whereKey($parent)->exists());
        $this->assertModelExists($reaction);

        $parent->deleteForEveryone($sender);
        $this->assertSoftDeleted($parent);
        $this->assertModelExists($reaction);
        $this->assertSame($parent->id, $reply->fresh()->reply_id);
        $this->assertDatabaseCount(Wirechat::actionModelTable(), 0);
        $this->assertIntegrity();

        $parent->forceDelete();
        $this->assertModelMissing($reaction);
        $this->assertNull($reply->fresh()->reply_id);
    }

    public function test_conversation_events_clean_up_files_and_group_relations_beyond_the_foreign_keys(): void
    {
        $disk = Storage::fake(Wirechat::storage()->disk());
        $this->assertSame(Wirechat::formatTableName('media'), Wirechat::attachmentModelTable());
        [$owner, $guest] = User::factory(2)->create()->all();
        $chat = $owner->createGroup('Cleanup');
        $group = $chat->group;
        $invite = $group->inviteLinks()->create(['panel_id' => 'test', 'token' => 'fixture']);
        $reviewed = $group->requestToJoin($guest, $invite);
        $reviewed->dismiss($owner);
        $pending = $group->requestToJoin($guest);
        $this->assertNotSame($reviewed->id, $pending->id);

        $message = $owner->sendMessageTo($chat, 'Media');
        foreach (['photo' => $message->attachment(), 'cover' => $group->cover()] as $name => $relation) {
            $relation->create([
                'file_name' => $name, 'file_path' => $name, 'original_name' => $name,
                'mime_type' => 'image/png', 'url' => '/'.$name,
            ]);
            $disk->put($name, 'fixture');
            $disk->put(Thumbnails::path($name, 'small'), 'thumbnail');
        }
        $this->assertCount(4, $disk->allFiles());
        $this->assertDatabaseCount(Wirechat::attachmentModelTable(), 2);
        $this->assertIntegrity();

        DB::beginTransaction();
        try {
            DB::table($chat->getTable())->where('id', $chat->id)->delete();
            $this->assertSame([], DB::select('pragma foreign_key_check'));
            $this->assertSame([
                'groups_missing_conversation' => 1,
                'attachments_missing_message' => 1,
            ], array_filter((new SchemaIntegrity(DB::connection()))->counts()));
            $this->assertCount(4, $disk->allFiles());
        } finally {
            DB::rollBack();
        }

        $chat->delete();
        $this->assertModelMissing($group);
        $this->assertModelMissing($invite);
        $this->assertModelMissing($pending);
        $this->assertModelMissing($reviewed);
        $this->assertDatabaseCount(Wirechat::attachmentModelTable(), 0);
        $this->assertSame([], $disk->allFiles());
        $this->assertIntegrity();
    }

    public function test_read_only_counts_detect_logical_errors_even_when_foreign_key_check_is_clean(): void
    {
        $map = Relation::morphMap();
        Relation::morphMap([
            'room' => Wirechat::groupModelClass(),
            'member' => Wirechat::participantModelClass(),
            'post' => Wirechat::messageModelClass(),
        ]);
        $this->beforeApplicationDestroyed(static function () use ($map): void {
            Relation::morphMap($map, false);
        });

        [$owner, $guest] = User::factory(2)->create()->all();
        $first = $owner->createGroup('First');
        $second = $owner->createGroup('Second');
        $parent = $owner->sendMessageTo($first, 'Parent');
        $reply = $owner->sendMessageTo($second, 'Reply');
        $reply->update(['reply_id' => $parent->id]);
        $reply->reactions()->create(['participant_id' => $parent->participant_id, 'emoji' => '👍']);
        $first->messages()->create(['participant_id' => $reply->participant_id]);
        $first->group()->create(['name' => 'Duplicate']);
        $owner->createConversationWith($guest)->group()->create(['name' => 'Wrong type']);

        // Check the configured aliases and class names while ignoring unknown host targets.
        foreach (['post', Wirechat::participantModelClass(), 'host-model'] as $type) {
            Wirechat::actionModelClass()::create([
                'actionable_id' => 999, 'actionable_type' => $type, 'type' => Actions::ARCHIVE,
                'actor_id' => 999, 'actor_type' => $type === 'post' ? 'member' : $owner->getMorphClass(),
            ]);
        }

        $group = $second->group;
        $invite = $group->inviteLinks()->create(['panel_id' => 'test', 'token' => 'fixture']);
        $group->requestToJoin($guest, $invite);
        DB::table($group->getTable())->where('id', $group->id)->delete();

        $this->assertSame([], DB::select('pragma foreign_key_check'));
        $checks = new SchemaIntegrity(DB::connection());
        DB::enableQueryLog();
        try {
            $counts = $checks->counts();
            $queries = DB::getQueryLog();
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }

        $this->assertEquals([
            'duplicate_group_conversations' => 1,
            'join_requests_missing_group' => 1,
            'invites_missing_group' => 1,
            'actions_missing_message' => 1,
            'actions_missing_participant' => 1,
            'actions_missing_participant_actor' => 1,
            'messages_wrong_conversation' => 1,
            'replies_wrong_conversation' => 1,
            'reactions_wrong_conversation' => 1,
            'group_conversations_missing_group' => 1,
            'groups_wrong_conversation_type' => 1,
        ], array_filter($counts));

        $this->assertNotEmpty($queries);
        foreach ($queries as $query) {
            $this->assertMatchesRegularExpression('/^select (count\(\*\)|exists)/i', $query['query']);
        }

        $invite->delete();
        $this->assertSame(1, $checks->counts()['join_requests_missing_invite']);
    }

    public function test_unavailable_reaction_checks_are_distinct_from_zero_violations(): void
    {
        DB::beginTransaction();
        try {
            Schema::rename(Wirechat::messageReactionModelTable(), Wirechat::formatTableName('other_reactions'));
            $counts = (new SchemaIntegrity(DB::connection()))->counts();
            $this->assertSame([
                'duplicate_reactions', 'reactions_missing_message', 'reactions_missing_participant', 'reactions_wrong_conversation',
            ], array_keys($counts, null, strict: true));
        } finally {
            DB::rollBack();
        }
        $this->assertIntegrity();
    }

    private function assertIntegrity(): void
    {
        $this->assertSame([], DB::select('pragma foreign_key_check'));
        $counts = (new SchemaIntegrity(DB::connection()))->counts();
        $this->assertSame([], array_filter($counts, static fn (?int $count): bool => $count !== 0));
    }

    private function assertRejectedInsert(Model $row, array $changes, string $constraint): void
    {
        $attributes = $row->getAttributes();
        unset($attributes[$row->getKeyName()]);

        try {
            DB::table($row->getTable())->insert(array_replace($attributes, $changes));
            $this->fail('Unexpected insert into '.$row->getTable());
        } catch (QueryException $exception) {
            $this->assertStringContainsString($constraint.' constraint failed', $exception->getMessage());
        }
    }
}
