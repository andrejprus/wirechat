<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Wirechat\Wirechat\Events\MessageDeleted;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Http\Resources\AttachmentResource;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Group\Info;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\Send;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Banned;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Members;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Livewire\New\Chat as NewChat;
use Wirechat\Wirechat\Livewire\New\Group as NewGroup;
use Wirechat\Wirechat\Livewire\Widgets\Wirechat as Widget;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Models\Message;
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

    if ($action === 'receive then send') {
        $this->travel(1)->seconds();
        $chat->set('body', 'new')->call('sendMessage');

        expect($loaded())->toContain($message->id)
            ->and($conversation->getUnreadCountFor($auth))->toBe(0);

        return;
    }

    $chat->call('appendNewMessage', ['message' => ['id' => $message->id, 'conversation_id' => $conversation->id]]);

    expect($loaded())->toBe($window)
        ->and($conversation->getUnreadCountFor($auth))->toBeGreaterThan(0);

    $this->travel(1)->seconds();
    $chat->call('loadNewer');

    expect($loaded())->toBe(array_slice($all(), -count($loaded())))
        ->and($conversation->getUnreadCountFor($auth))->toBe(0);
})->with(['send', 'receive', 'receive then send']);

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
    testPanelProvider()->messageRequests()->maxPendingRequestMessages(5)->messageRequestCooldownDays(1);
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
        ->and($sender->sendMessageTo($recipient, 'again'))->toBeNull()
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

it('queries for participants without scopes when the relation is loaded', function () {
    [$auth, $peer] = User::factory()->count(2)->create();
    $conversation = $auth->createConversationWith($peer);
    $conversation->load('participants');

    expect($conversation->participant($peer, withoutGlobalScopes: true))->not->toBeNull()
        ->and($peer->belongsToConversation($conversation, withoutGlobalScopes: true))->toBeTrue();
});

it('keeps a parent whose reply the deleter no longer sees', function () {
    [$auth, $peer] = User::factory()->count(2)->create();
    $conversation = $auth->createConversationWith($peer);
    $this->actingAs($auth);
    $parent = $auth->sendMessageTo($conversation, 'parent');
    $reply = $peer->sendMessageTo($conversation, 'reply');
    $reply->update(['reply_id' => $parent->id]);
    $reply->deleteFor($auth);

    $parent->deleteForEveryone($auth);

    expect($parent->newQueryWithoutScopes()->find($parent->id)?->trashed())->toBeTrue()
        ->and($reply->newQueryWithoutScopes()->find($reply->id)->reply_id)->toBe($parent->id);
});

it('lets the recipient of a pending request jump to a message', function () {
    testPanelProvider()->messageRequests();
    [$sender, $recipient] = User::factory()->count(2)->create();
    $this->actingAs($sender);
    $conversation = $sender->sendMessageRequestTo($recipient);
    $message = $sender->sendMessageTo($conversation, 'first');

    Livewire::actingAs($recipient)->test(Chat::class, ['conversation' => $conversation->id])
        ->call('jumpToMessage', $message->id)
        ->assertOk()
        ->assertDispatched('scroll-to-message');
});

it('gives back the reserved slot when a like or an edit fails to save', function (string $action) {
    testPanelProvider()->messageRequests()->heart()->maxPendingRequestMessages(3);
    [$sender, $recipient] = User::factory()->count(2)->create();
    $this->actingAs($sender);
    $conversation = $sender->sendMessageRequestTo($recipient);
    $message = $sender->sendMessageTo($conversation, 'first');
    $request = $conversation->pendingMessageRequests()->sole();
    $used = $request->usedPendingMessages();
    $chat = Livewire::test(Chat::class, ['conversation' => $conversation->id]);

    Event::listen('eloquent.saving: '.Message::class, fn () => throw new RuntimeException('disk full'));

    expect(fn () => $action === 'like'
        ? $chat->call('sendLike')
        : $chat->set('editingMessageId', $message->id)->set('editBody', 'changed')->call('updateMessage'))
        ->toThrow(Exception::class);

    expect($request->fresh()->usedPendingMessages())->toBe($used);
})->with(['like', 'edit']);

it('counts the send rate per participant type, not per id alone', function () {
    [$auth, $peer] = User::factory()->count(2)->create();
    $conversation = $auth->createConversationWith($peer);
    RateLimiter::increment('send-message:'.$auth->getMorphClass().':'.$auth->id);

    Livewire::actingAs($auth)->test(Chat::class, ['conversation' => $conversation->id])
        ->set('body', 'hi')->call('sendMessage');

    expect(RateLimiter::attempts('send-message:'.$auth->getMorphClass().':'.$auth->id))->toBe(2);
});

it('puts the id and the type of an attachment owner in their own fields', function () {
    $attachment = new Attachment(['attachable_id' => 7, 'attachable_type' => 'message']);

    expect((new AttachmentResource($attachment))->toArray(request()))
        ->toMatchArray(['attachable_id' => 7, 'attachable_type' => 'message']);
});

it('does not report an upgrade that SQLite cannot make', function () {
    $table = Wirechat::attachmentModelTable();

    expect(Artisan::call('wirechat:upgrade-morph-columns'))->toBe(1);

    // attachable_type is a string already.
    expect(Artisan::output())->toContain("{$table}.attachable_id")
        ->not->toContain("{$table}.attachable_type")
        ->not->toContain('Updated attachable_id');
});

it('gives back the reserved slot when an invite link cannot be sent', function () {
    testPanelProvider()->messageRequests()->groupInvitations();
    [$sender, $recipient] = User::factory()->count(2)->create();
    $this->actingAs($sender);
    $group = $sender->createGroup('Circle');
    $invite = $group->group->inviteLinks()->create([
        'panel_id' => testPanelProvider()->getId(),
        'token' => Invite::generateToken(),
        'created_by_id' => $sender->getKey(),
        'created_by_type' => $sender->getMorphClass(),
        'is_primary' => true,
    ]);
    $conversation = $sender->sendMessageRequestTo($recipient);
    $send = Livewire::test(Send::class, ['conversation' => $group, 'invite' => $invite, 'panel' => testPanelProvider()->getId()])
        ->set('search', $recipient->name)
        ->call('toggleMember', $recipient->getKey(), $recipient->getMorphClass());

    Event::listen('eloquent.saving: '.Message::class, fn () => throw new RuntimeException('disk full'));

    expect(fn () => $send->call('save'))->toThrow(Exception::class)
        ->and($conversation->pendingMessageRequests()->sole()->usedPendingMessages())->toBe(0);
});
