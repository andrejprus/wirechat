<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Wirechat\Wirechat\Events\MessageDeleted;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Group\Info;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\Send;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Banned;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Members;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Livewire\New\Chat as NewChat;
use Wirechat\Wirechat\Livewire\New\Group as NewGroup;
use Wirechat\Wirechat\Livewire\Widgets\Wirechat as Widget;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelRegistry;

it('does not send a link that was revoked or belongs to another panel', function (string $case) {
    testPanelProvider()->groupInvitations()->searchableAttributes(['name']);
    [$owner, $friend] = [User::factory()->create(), User::factory()->create(['name' => 'Riley Friend'])];
    $this->actingAs($owner);
    $group = $owner->createGroup('Circle');
    $invite = $group->group->inviteLinks()->create(['panel_id' => testPanelProvider()->getId(), 'token' => Invite::generateToken(), 'is_primary' => true]);

    if ($case === 'panel') {
        $invite->update(['panel_id' => 'another-panel']);

        Livewire::test(Send::class, ['conversation' => $group, 'invite' => $invite])->assertStatus(404);

        return;
    }

    $component = Livewire::test(Send::class, ['conversation' => $group, 'invite' => $invite])
        ->set('search', 'Riley')
        ->call('toggleMember', $friend->getKey(), $friend->getMorphClass());
    $invite->revoke();

    $component->call('save')->assertStatus(410);

    expect($owner->conversations()->count())->toBe(1);
})->with(['revoked', 'panel']);

it('lists, removes and unbans a member whose account was deleted', function () {
    [$owner, $gone] = User::factory()->count(2)->create();
    $this->actingAs($owner);
    $group = $owner->createGroup('Circle');
    $member = $group->addParticipant($gone);
    $gone->delete();

    Livewire::test(Members::class, ['conversation' => $group])
        ->assertSee(__('wirechat::chat.labels.user'))
        ->call('banMember', $member->id)
        ->assertOk();

    Livewire::test(Banned::class, ['conversation' => $group])->call('liftBan', $member->id)->assertOk();
});

it('shows the latest messages without a gap when sending or receiving after a jump into history', function (string $action) {
    [$auth, $peer] = User::factory()->count(2)->create();
    $conversation = $auth->createConversationWith($peer, 'Message 1');
    foreach (range(2, 30) as $index) {
        $auth->sendMessageTo($conversation, "Message {$index}");
    }
    $all = fn () => $conversation->messages()->orderBy('created_at')->orderBy('id')->pluck('id')->all();

    $chat = Livewire::actingAs($auth)->test(Chat::class, ['conversation' => $conversation->id])->call('jumpToMessage', $all()[11]);
    $loaded = fn () => collect($chat->instance()->loadedMessages)->flatten(1)->pluck('id')->all();
    $window = $loaded();

    if ($action === 'send') {
        $chat->set('body', 'new')->call('sendMessage');

        expect($loaded())->toBe(array_slice($all(), -count($loaded())))
            ->and($chat->instance()->canLoadNewer)->toBeFalse()
            ->and($chat->instance()->anchorId)->toBeNull();

        return;
    }

    $this->travel(1)->seconds();
    $message = $peer->sendMessageTo($conversation, 'from the peer');
    $chat->call('appendNewMessage', ['message' => ['id' => $message->id, 'conversation_id' => $conversation->id]]);

    expect($loaded())->toBe($window)
        ->and($conversation->getUnreadCountFor($auth))->toBeGreaterThan(0);

    $this->travel(1)->seconds();
    $chat->call('loadNewer');

    expect($loaded())->toBe(array_slice($all(), -count($loaded())))
        ->and($conversation->getUnreadCountFor($auth))->toBe(0);
})->with(['send', 'receive']);

it('broadcasts a deletion on the channel of the panel it happened in', function () {
    $second = Panel::make()->id('second')->path('second');
    app(PanelRegistry::class)->register($second);
    [$auth, $peer] = User::factory()->count(2)->create();
    $conversation = $auth->createConversationWith($peer, 'hello');
    $message = $conversation->messages()->sole();
    Event::fake([MessageDeleted::class]);

    Livewire::actingAs($auth)->test(Chat::class, ['conversation' => $conversation->id, 'panel' => 'second'])
        ->call('deleteForEveryone', encrypt($message->id));

    Event::assertDispatched(MessageDeleted::class, fn (MessageDeleted $event) => $event->broadcastOn()[0]->name === "private-second.conversation.{$conversation->id}");
});

it('refuses the new chat and new group dialogs when the panel turns them off', function (Closure $disable, string $component) {
    $this->actingAs(User::factory()->create(['email_verified_at' => now()]));
    testPanelProvider()->createChatAction()->createGroupAction();
    $open = Livewire::test($component)->assertOk();

    $disable(testPanelProvider());

    Livewire::test($component)->assertStatus(403);
    // A dialog that was already open stops working too.
    $open->set('search', 'a')->assertStatus(403);
})->with([
    'createChatAction(false)' => [fn (Panel $panel) => $panel->createChatAction(false), NewChat::class],
    'createGroupAction(false)' => [fn (Panel $panel) => $panel->createGroupAction(false), NewGroup::class],
    'groups(false)' => [fn (Panel $panel) => $panel->groups(false), NewGroup::class],
]);

it('rerenders the widget with an open chat and the emoji picker', function () {
    testPanelProvider()->emojiPicker();
    [$auth, $peer] = User::factory()->count(2)->create();
    $conversation = $auth->createConversationWith($peer, 'hello');

    Livewire::actingAs($auth)->test(Widget::class)
        ->call('openChatWidget', $conversation->id)
        ->call('$refresh')
        ->assertOk();
});

/** @return array{User, Wirechat\Wirechat\Models\Conversation, string} */
function groupWithCover(): array
{
    Storage::fake(Wirechat::storage()->disk());
    $owner = User::factory()->create();
    test()->actingAs($owner);
    $conversation = $owner->createGroup('Circle', photo: UploadedFile::fake()->image('cover.png'));

    return [$owner, $conversation, $conversation->group->cover->file_path];
}

it('takes the cover, its file and the invite links with a deleted group', function () {
    [, $conversation, $path] = groupWithCover();
    $group = $conversation->group;
    $group->inviteLinks()->create(['panel_id' => testPanelProvider()->getId(), 'token' => Invite::generateToken()]);

    $conversation->delete();

    expect($group->cover()->exists())->toBeFalse()
        ->and($group->inviteLinks()->exists())->toBeFalse()
        ->and(Storage::disk(Wirechat::storage()->disk())->exists($path))->toBeFalse();
});

it('removes the file with a deleted group photo', function () {
    [, $conversation, $path] = groupWithCover();

    Livewire::test(Info::class, ['conversation' => $conversation])->call('deletePhoto');

    expect($conversation->group->cover()->exists())->toBeFalse()
        ->and(Storage::disk(Wirechat::storage()->disk())->exists($path))->toBeFalse();
});

it('applies the strictest request limit and cooldown of all panels', function (string $current) {
    testPanelProvider()->maxPendingRequestMessages(5)->messageRequestCooldownDays(1);
    $panels = app(PanelRegistry::class);
    $panels->register(Panel::make()->id('strict')->path('strict')->messageRequests()->maxPendingRequestMessages(2)->messageRequestCooldownDays(30));
    $panels->register(Panel::make()->id('open')->path('open'));
    $panels->setCurrent($current);
    [$sender, $recipient] = User::factory()->count(2)->create();
    $this->actingAs($sender);
    $conversation = $sender->sendMessageRequestTo($recipient);

    expect($conversation->pendingMessageLimit(Wirechat::getPanel($current)))->toBe(2);

    $conversation->dismissMessageRequestFor($recipient, $recipient);
    $this->travel(10)->days();

    expect($sender->sendMessageRequestTo($recipient))->toBeNull()
        ->and($sender->createConversationWith($recipient))->toBeNull()
        ->and($recipient->createConversationWith($sender))->not->toBeNull()
        // An existing chat still opens.
        ->and($sender->createConversationWith($recipient))->not->toBeNull();
})->with(['test', 'strict', 'open']);

it('reads and keeps message meta that is empty, broken or no array', function (?string $stored) {
    config()->set('wirechat.encryption.enabled', false);
    [$auth, $peer] = User::factory()->count(2)->create();
    $conversation = $auth->createConversationWith($peer, 'hello');
    $id = $conversation->messages()->sole()->id;
    $table = DB::table(Wirechat::formatTableName('messages'));
    (clone $table)->where('id', $id)->update(['meta' => $stored]);

    $message = $conversation->messages()->findOrFail($id);
    expect($message->body)->toBe('hello');
    $message->forceFill(['kept_at' => now()])->save();

    expect($table->where('id', $id)->value('meta'))->toBe($stored);

    $message->body = 'changed';
    $message->save();

    expect($table->where('id', $id)->value('meta'))->toBe($stored)
        ->and($message->fresh()->body)->toBe('changed');
})->with([null, 'null', '{}', '[]', '{bad', '5', '"x"', 'true', '0']);

it('searches percent and underscore as ordinary characters', function () {
    testPanelProvider()->searchableAttributes(['name']);
    // A panel without a search callback, which runs the package's own query.
    $search = Panel::make()->id('plain')->searchableAttributes(['name']);
    $auth = User::factory()->create(['name' => 'Searcher']);
    $this->actingAs($auth);
    foreach (['100% Real', '100 Real', 'snake_case', 'snakeXcase', 'bang!'] as $name) {
        User::factory()->create(['name' => $name]);
    }
    $found = fn (string $needle) => $search->searchUsers($needle)->collection->pluck('wirechat_name')->all();

    expect($found('0%'))->toHaveCount(1)
        ->and($found('e_c'))->toHaveCount(1)
        ->and($found('!'))->toHaveCount(1);

    $auth->createGroup('50% off');
    $auth->createGroup('500 off');

    $chats = Livewire::test(Chats::class)->set('search', '0%');
    $chats->assertSee('50% off')->assertDontSee('500 off');
});
