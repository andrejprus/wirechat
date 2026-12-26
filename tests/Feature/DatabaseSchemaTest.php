<?php

namespace Wirechat\Wirechat\Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Wirechat\Wirechat\Enums\Actions;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('wirechat.table_prefix', 'probe_');
        $app['config']->set('wirechat.uses_uuid_for_conversations', true);
        $app['config']->set('database.connections.testbench.foreign_key_constraints', true);
    }

    public function test_foreign_keys_have_a_leading_index_in_the_migrated_schema(): void
    {
        $covered = [];
        foreach (Schema::getTableListing(Schema::getCurrentSchemaName(), schemaQualified: false) as $table) {
            if (! str_starts_with($table, Wirechat::tablePrefix())) {
                continue;
            }

            $indexes = Schema::getIndexes($table);
            foreach (Schema::getForeignKeys($table) as $key) {
                $columns = $key['columns'];
                $label = $table.'.'.implode(',', $columns);
                $this->assertTrue(array_any($indexes, fn ($index) => array_slice($index['columns'], 0, count($columns)) === $columns), $label);
                $covered[] = $label;
            }
        }

        foreach ([
            'participants.conversation_id', 'messages.conversation_id', 'messages.reply_id',
            'messages.participant_id', 'message_requests.conversation_id',
            'message_reactions.message_id', 'message_reactions.participant_id',
        ] as $key) {
            $this->assertContains(Wirechat::formatTableName($key), $covered);
        }
    }

    public function test_uuid_conversations_keep_integer_participant_keys_and_indexed_message_order(): void
    {
        $sender = User::factory()->create();
        $reader = User::factory()->create();
        $conversation = $sender->createConversationWith($reader);
        $first = $sender->sendMessageTo($conversation, 'first');
        $last = $sender->sendMessageTo($conversation, 'last');
        $this->actingAs($reader);

        $this->assertTrue(Str::isUuid($conversation->getKey()));
        $this->assertSame($conversation->getKey(), $last->conversation_id);
        $this->assertIsInt(DB::table(Wirechat::messageModelTable())->where('id', $last->id)->value('participant_id'));
        $this->assertSame($sender->getKey(), DB::table(Wirechat::participantModelTable())->where('id', $last->participant_id)->value('participantable_id'));
        $this->assertSame($sender->getKey(), $last->participant->participantable->getKey());

        $query = Conversation::query()->whereKey($conversation)->withLastMessageId();
        $listed = $query->get();
        Conversation::loadLastMessages($listed);
        $this->assertTrue($listed->sole()->lastMessage->is($last));

        if (DB::getDriverName() === 'sqlite') {
            $plan = DB::select('explain query plan '.$query->toSql(), $query->getBindings());
            $this->assertStringContainsString('probe_messages_conv_date_idx', implode("\n", array_column($plan, 'detail')));
        }

        $messages = Wirechat::messageModelTable();
        DB::table($messages)->where('id', $last->id)->update(['reply_id' => $first->id]);
        DB::table($messages)->where('id', $first->id)->delete();
        $this->assertDatabaseHas($messages, ['id' => $last->id, 'reply_id' => null]);

        DB::table(Wirechat::participantModelTable())->where('id', $last->participant_id)->delete();
        $this->assertDatabaseMissing($messages, ['id' => $last->id]);
    }

    public function test_a_nonexistent_uuid_parent_is_rejected_by_the_database(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/foreign key/i');
        DB::table(Wirechat::participantModelTable())->insert([
            'conversation_id' => (string) Str::uuid7(),
            'participantable_id' => 1,
            'participantable_type' => User::class,
            'role' => 'participant',
        ]);
    }

    public function test_attachment_and_action_morphs_resolve_the_integer_message_of_a_uuid_conversation(): void
    {
        $sender = User::factory()->create();
        $conversation = $sender->createConversationWith(User::factory()->create());
        $message = $sender->sendMessageTo($conversation, 'example');
        $attachment = $message->attachment()->create([
            'file_path' => 'attachments/example.txt',
            'file_name' => 'example.txt',
            'original_name' => 'example.txt',
            'mime_type' => 'text/plain',
            'url' => '/attachments/example.txt',
        ]);
        $action = $message->actions()->create([
            'actor_id' => $sender->getKey(),
            'actor_type' => $sender->getMorphClass(),
            'type' => Actions::ARCHIVE,
        ]);

        $this->assertTrue(Str::isUuid($conversation->getKey()));
        $attachment->refresh()->load('attachable');
        $action->refresh()->load('actionable', 'actor');
        $this->assertSame($message->getKey(), $attachment->getAttribute('attachable_id'));
        $this->assertSame($message->getKey(), $action->getAttribute('actionable_id'));
        $this->assertTrue($attachment->getRelation('attachable')->is($message));
        $this->assertTrue($action->getRelation('actionable')->is($message));
        $this->assertTrue($action->getRelation('actor')->is($sender));
    }

    public function test_rolling_back_optimized_indexes_keeps_a_host_reply_index_for_full_teardown(): void
    {
        $table = Wirechat::messageModelTable();
        Schema::table($table, fn ($blueprint) => $blueprint->index('reply_id', 'host_reply_lookup'));

        foreach (['000003_add_wirechat_lookup_indexes', '000002_add_wirechat_performance_indexes'] as $name) {
            (require __DIR__.'/../../database/migrations/2026_12_25_'.$name.'.php')->down();
        }

        $this->assertTrue(Schema::hasIndex($table, 'host_reply_lookup'));
        if (DB::getDriverName() === 'sqlite') {
            $plan = DB::select('explain query plan drop table if exists "probe_messages"');
            $this->assertStringContainsString('host_reply_lookup', implode("\n", array_column($plan, 'detail')));
        }
    }
}
