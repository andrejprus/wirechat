<?php

namespace Wirechat\Wirechat\Tests\Feature\Chat;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Wirechat\Wirechat\Enums\Actions;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Chat as ChatBox;
use Wirechat\Wirechat\Models\MessageReaction;
use Wirechat\Wirechat\Tests\TestCase;

/** Message actions with `uses_uuid_for_conversations` on, so it applies to the migrations. */
class MessageActionsUuidTest extends TestCase
{
    protected function defineEnvironment($app)
    {
        parent::defineEnvironment($app);

        $app['config']->set('wirechat.uses_uuid_for_conversations', true);
        $app['config']->set('database.connections.testbench.foreign_key_constraints', true);
    }

    public function test_edit_and_reactions_work_with_uuid_conversations(): void
    {
        Wirechat::getPanel('test')->editMessageAction()->messageReactions();

        $auth = User::factory()->create();
        $conversation = $auth->createConversationWith(User::factory()->create());
        $message = $auth->sendMessageTo($conversation, 'Original');

        $this->assertTrue(Str::isUuid($conversation->id));

        Livewire::actingAs($auth)->test(ChatBox::class, ['conversation' => $conversation->id])
            ->call('startEditingMessage', encrypt($message->id))
            ->set('editBody', 'Changed')
            ->call('updateMessage')
            ->call('reactToMessage', encrypt($message->id), '👍')
            ->call('refreshChangedMessage', ['message' => ['id' => $message->id, 'conversation_id' => $conversation->id]])
            ->assertSee('Changed')
            ->assertSeeHtml('dusk="message_reactions"');

        $this->assertSame(1, MessageReaction::count());
        $this->assertSame(1, (int) DB::selectOne('PRAGMA foreign_keys')->foreign_keys);

        $conversation->delete();

        $this->assertSame(0, MessageReaction::count());
    }

    public function test_dismissing_a_request_removes_only_actions_with_the_full_uuid(): void
    {
        Wirechat::getPanel('test')->messageRequests();
        [$sender, $recipient] = User::factory(2)->create()->all();
        $request = $sender->sendMessageRequestTo($recipient);
        $this->assertTrue(Str::isUuid($request->getKey()));

        $attributes = ['actor_type' => $sender->getMorphClass(), 'actor_id' => $sender->getKey(), 'type' => Actions::ARCHIVE];
        $matching = $request->actions()->create($attributes);
        $other = Wirechat::actionModelClass()::create($attributes + [
            'actionable_id' => (int) substr($request->getKey(), 0, 8),
            'actionable_type' => $request->getMorphClass(),
        ]);

        $request->dismissMessageRequestFor($recipient);

        $this->assertModelMissing($request);
        $this->assertModelMissing($matching);
        $this->assertModelExists($other);
    }
}
