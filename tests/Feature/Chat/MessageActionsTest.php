<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Wirechat\Wirechat\Events\MessageReactionUpdated;
use Wirechat\Wirechat\Events\MessageUpdated;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Chat as ChatBox;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\MessageReaction;

function enableMessageActions(): void
{
    testPanelProvider()
        ->copyMessageAction()
        ->downloadAttachmentAction()
        ->editMessageAction()
        ->messageReactions();
}

/** @return array{User, User, Conversation, Message} */
function privateChatWithMessage(string $body = 'Original text'): array
{
    $auth = User::factory()->create(['name' => 'Ann']);
    $peer = User::factory()->create(['name' => 'Bob']);
    $conversation = $auth->createConversationWith($peer);
    $message = $auth->sendMessageTo($conversation, $body);

    return [$auth, $peer, $conversation, $message];
}

function chatAs(User $user, $conversation)
{
    return Livewire::actingAs($user)->test(ChatBox::class, ['conversation' => $conversation->id]);
}

/** A group where only admins may send, with one plain member. */
function adminOnlyGroup(): array
{
    $owner = User::factory()->create(['name' => 'Owner']);
    $member = User::factory()->create(['name' => 'Member']);
    $conversation = $owner->createGroup('Team');
    $conversation->addParticipant($member);
    $ownMessage = $member->sendMessageTo($conversation, 'From member');
    $group = $conversation->group;
    $group->allow_members_to_send_messages = false;
    $group->save();

    expect($conversation->fresh()->group->allowsMembersToSendMessages())->toBeFalse();

    return [$owner, $member, $conversation->fresh(), $ownMessage];
}

describe('toggles', function () {
    test('every new action is off by default', function () {
        $panel = testPanelProvider();

        expect($panel->hasCopyMessageAction())->toBeFalse()
            ->and($panel->hasDownloadAttachmentAction())->toBeFalse()
            ->and($panel->hasEditMessageAction())->toBeFalse()
            ->and($panel->hasMessageReactions())->toBeFalse();
    });

    test('the toggles accept closures', function () {
        $panel = testPanelProvider()
            ->copyMessageAction(fn () => true)
            ->editMessageAction(fn () => false)
            ->reactionEmojis(fn () => ['🎉']);

        expect($panel->hasCopyMessageAction())->toBeTrue()
            ->and($panel->hasEditMessageAction())->toBeFalse()
            ->and($panel->getReactionEmojis())->toBe(['🎉']);
    });

    test('nothing new is rendered with the toggles off', function () {
        [$auth, , $conversation] = privateChatWithMessage();

        chatAs($auth, $conversation)
            ->assertDontSeeHtml('dusk="copy_message_button"')
            ->assertDontSeeHtml('dusk="edit_message_button"')
            ->assertDontSeeHtml('dusk="download_attachment_button"')
            ->assertDontSeeHtml('dusk="message_reaction_picker"');
    });

    test('the new actions abort with the toggles off', function () {
        [$auth, , $conversation, $message] = privateChatWithMessage();

        chatAs($auth, $conversation)->call('startEditingMessage', encrypt($message->id))->assertStatus(403);
        chatAs($auth, $conversation)->call('reactToMessage', encrypt($message->id), '👍')->assertStatus(403);
        chatAs($auth, $conversation)->call('downloadMessageAttachment', encrypt($message->id))->assertStatus(403);
    });

    test('the reactions table is never touched while reactions are off', function () {
        testPanelProvider()->copyMessageAction()->downloadAttachmentAction()->editMessageAction();
        Schema::drop(Wirechat::messageReactionModelTable());

        [$auth, , $conversation, $message] = privateChatWithMessage();

        chatAs($auth, $conversation)
            ->assertSee('Original text')
            ->set('body', 'Second')
            ->call('sendMessage')
            ->assertSee('Second')
            ->call('startEditingMessage', encrypt($message->id))
            ->set('editBody', 'Changed')
            ->call('updateMessage')
            ->assertSee('Changed')
            ->call('deleteForEveryone', encrypt($message->id))
            ->assertOk()
            ->assertDontSee('Changed');

        $conversation->delete();
    });
});

describe('who is offered what', function () {
    beforeEach(fn () => enableMessageActions());

    test('a private chat offers copy, edit and reactions on own messages', function () {
        [$auth, , $conversation] = privateChatWithMessage();

        chatAs($auth, $conversation)
            ->assertSeeHtml('dusk="copy_message_button"')
            ->assertSeeHtml('dusk="edit_message_button"')
            ->assertSeeHtml('dusk="message_reaction_picker"')
            ->assertDontSeeHtml('dusk="download_attachment_button"');
    });

    test('other people messages cannot be edited', function () {
        [, $peer, $conversation] = privateChatWithMessage();

        chatAs($peer, $conversation)
            ->assertSeeHtml('dusk="copy_message_button"')
            ->assertSeeHtml('dusk="message_reaction_picker"')
            ->assertDontSeeHtml('dusk="edit_message_button"');
    });

    test('a member of an admin only group may copy but not edit or react', function () {
        [, $member, $conversation] = adminOnlyGroup();

        chatAs($member, $conversation)
            ->assertSeeHtml('dusk="copy_message_button"')
            ->assertDontSeeHtml('dusk="edit_message_button"')
            ->assertDontSeeHtml('dusk="message_reaction_picker"');
    });
});

describe('editing', function () {
    beforeEach(fn () => enableMessageActions());

    test('the owner can edit and the message is marked as edited', function () {
        Event::fake([MessageUpdated::class]);
        [$auth, , $conversation, $message] = privateChatWithMessage();

        chatAs($auth, $conversation)
            ->call('startEditingMessage', encrypt($message->id))
            ->assertSet('editBody', 'Original text')
            ->assertSeeHtml('dusk="edit_message_form"')
            ->set('editBody', 'Edited text')
            ->call('updateMessage')
            ->assertSet('editingMessageId', null)
            ->assertSee('Edited text')
            ->assertSeeHtml('dusk="message_edited"')
            ->assertDispatched('refresh');

        expect($message->fresh()->body)->toBe('Edited text')
            ->and($message->fresh()->isEdited())->toBeTrue();

        Event::assertDispatched(MessageUpdated::class, fn (MessageUpdated $event) => $event->message->is($message)
            && $event->broadcastOn()[0]->name === "private-test.conversation.{$conversation->id}"
            && $event->broadcastWith()['message'] === ['id' => $message->id, 'conversation_id' => $conversation->id]);
    });

    test('saving unchanged text does not mark the message', function () {
        Event::fake([MessageUpdated::class]);
        [$auth, , $conversation, $message] = privateChatWithMessage();

        chatAs($auth, $conversation)
            ->call('startEditingMessage', encrypt($message->id))
            ->call('updateMessage');

        expect($message->fresh()->isEdited())->toBeFalse();
        Event::assertNotDispatched(MessageUpdated::class);
    });

    test('an edited body stays encrypted at rest', function () {
        config()->set('wirechat.encryption.enabled', true);
        config()->set('wirechat.encryption.compression.min_bytes', 10);
        [$auth, , $conversation, $message] = privateChatWithMessage();
        $text = str_repeat('secret words ', 30);

        chatAs($auth, $conversation)
            ->call('startEditingMessage', encrypt($message->id))
            ->set('editBody', $text)
            ->call('updateMessage')
            ->assertSee('secret words');

        $row = DB::table(Wirechat::messageModelTable())->where('id', $message->id)->first();

        expect($row->body)->toStartWith('wcenc:v1:')
            ->and($row->meta)->toContain('edited_at')
            ->and($message->fresh()->body)->toBe($text);
    });

    test('the reply preview and the chat list show the new text', function () {
        [$auth, $peer, $conversation, $message] = privateChatWithMessage();

        chatAs($peer, $conversation)->call('setReply', encrypt($message->id))->set('body', 'A reply')->call('sendMessage');

        chatAs($auth, $conversation)
            ->call('startEditingMessage', encrypt($message->id))
            ->set('editBody', 'Fresh wording')
            ->call('updateMessage')
            ->assertDontSee('Original text');

        $last = $auth->sendMessageTo($conversation, 'Latest line');
        chatAs($auth, $conversation)
            ->call('startEditingMessage', encrypt($last->id))
            ->set('editBody', 'Latest line, fixed')
            ->call('updateMessage');

        Livewire::actingAs($auth)->test(Chats::class)->assertSee('Latest line, fixed');
    });

    test('an empty edit is rejected', function () {
        [$auth, , $conversation, $message] = privateChatWithMessage();

        chatAs($auth, $conversation)
            ->call('startEditingMessage', encrypt($message->id))
            ->set('editBody', '   ')
            ->call('updateMessage')
            ->assertHasErrors('editBody');

        expect($message->fresh()->body)->toBe('Original text');
    });

    test('someone else cannot edit the message', function () {
        [, $peer, $conversation, $message] = privateChatWithMessage();

        chatAs($peer, $conversation)->call('startEditingMessage', encrypt($message->id))->assertStatus(403);
    });

    test('a message from another conversation cannot be edited', function () {
        [$auth, , $conversation] = privateChatWithMessage();
        $other = $auth->createConversationWith(User::factory()->create());
        $foreign = $auth->sendMessageTo($other, 'Elsewhere');

        chatAs($auth, $conversation)->call('startEditingMessage', encrypt($foreign->id))->assertStatus(404);
    });

    test('a message the user removed for themselves cannot be edited', function () {
        [$auth, , $conversation, $message] = privateChatWithMessage();
        $component = chatAs($auth, $conversation);
        $this->actingAs($auth);
        $message->deleteFor($auth);

        $component->call('startEditingMessage', encrypt($message->id))->assertStatus(404);
    });

    test('a member of an admin only group cannot edit', function () {
        [, $member, $conversation, $ownMessage] = adminOnlyGroup();

        chatAs($member, $conversation)->call('startEditingMessage', encrypt($ownMessage->id))->assertStatus(403);
    });

    test('a removed member cannot save an edit that was already open', function () {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $conversation = $owner->createGroup('Team');
        $participant = $conversation->addParticipant($member);
        $message = $member->sendMessageTo($conversation, 'Before removal');

        $component = chatAs($member, $conversation)
            ->call('startEditingMessage', encrypt($message->id))
            ->set('editBody', 'After removal');

        $participant->removeByAdmin($owner);

        $component->call('updateMessage')->assertStatus(403);

        expect($message->fresh()->body)->toBe('Before removal');
    });

    test('editing shares the send rate limit', function () {
        [$auth, , $conversation, $message] = privateChatWithMessage();

        $component = chatAs($auth, $conversation)->call('startEditingMessage', encrypt($message->id))->set('editBody', 'x');

        RateLimiter::increment('send-message:'.$auth->getMorphClass().':'.$auth->id, amount: 60);

        $component->call('updateMessage')->assertStatus(429);
    });
});

describe('reactions', function () {
    beforeEach(fn () => enableMessageActions());

    test('a participant can react, change the emoji and remove it', function () {
        Event::fake([MessageReactionUpdated::class]);
        [, $peer, $conversation, $message] = privateChatWithMessage();

        $component = chatAs($peer, $conversation)->call('reactToMessage', encrypt($message->id), '👍')
            ->assertSeeHtml('dusk="message_reactions"')
            ->assertSeeHtml('aria-pressed="true"');
        $participant = $conversation->participant($peer);

        expect(MessageReaction::pluck('emoji')->all())->toBe(['👍'])
            ->and(MessageReaction::first()->participant_id)->toBe($participant->id);

        $component->call('reactToMessage', encrypt($message->id), '😂');
        expect(MessageReaction::pluck('emoji')->all())->toBe(['😂']);

        // Reactions survive later requests (Livewire hydration).
        $component->call('$refresh')->assertSeeHtml('dusk="message_reactions"');

        $component->call('reactToMessage', encrypt($message->id), '😂')
            ->assertDontSeeHtml('dusk="message_reactions"');
        expect(MessageReaction::count())->toBe(0);

        Event::assertDispatched(MessageReactionUpdated::class, 3);
        Event::assertDispatched(MessageReactionUpdated::class, fn (MessageReactionUpdated $event) => $event->message->is($message)
            && $event->broadcastOn()[0]->name === "private-test.conversation.{$conversation->id}"
            && $event->broadcastWith()['message'] === ['id' => $message->id, 'conversation_id' => $conversation->id]);
    });

    test('only the configured emojis are accepted', function () {
        [$auth, , $conversation, $message] = privateChatWithMessage();

        chatAs($auth, $conversation)->call('reactToMessage', encrypt($message->id), '<script>')->assertStatus(422);

        expect(MessageReaction::count())->toBe(0);
    });

    test('an outsider cannot react through another conversation', function () {
        [, , , $message] = privateChatWithMessage();
        $outsider = User::factory()->create();
        $own = $outsider->createConversationWith(User::factory()->create());

        chatAs($outsider, $own)->call('reactToMessage', encrypt($message->id), '👍')->assertStatus(404);
    });

    test('a member of an admin only group cannot react', function () {
        [, $member, $conversation, $ownMessage] = adminOnlyGroup();

        chatAs($member, $conversation)->call('reactToMessage', encrypt($ownMessage->id), '👍')->assertStatus(403);
    });

    test('an admin of an admin only group can react', function () {
        [$owner, , $conversation, $ownMessage] = adminOnlyGroup();

        chatAs($owner, $conversation)->call('reactToMessage', encrypt($ownMessage->id), '👍')->assertOk();

        expect(MessageReaction::count())->toBe(1);
    });

    test('force deleting a message or a conversation removes its reactions', function () {
        DB::statement('PRAGMA foreign_keys = ON');
        [$auth, , $conversation, $message] = privateChatWithMessage();
        $second = $auth->sendMessageTo($conversation, 'Second');

        chatAs($auth, $conversation)
            ->call('reactToMessage', encrypt($message->id), '👍')
            ->call('reactToMessage', encrypt($second->id), '👍');
        expect(MessageReaction::count())->toBe(2);

        $message->forceDelete();
        expect(MessageReaction::count())->toBe(1);

        $conversation->delete();
        expect(MessageReaction::count())->toBe(0);
    });

    test('a custom reaction model is used', function () {
        config()->set('wirechat.models.message_reaction', CustomMessageReaction::class);
        [$auth, , $conversation, $message] = privateChatWithMessage();

        chatAs($auth, $conversation)->call('reactToMessage', encrypt($message->id), '👍');

        expect($message->reactions()->first())->toBeInstanceOf(CustomMessageReaction::class);
    });
});

class CustomMessageReaction extends MessageReaction {}

describe('downloading', function () {
    beforeEach(function () {
        enableMessageActions();
        testPanelProvider()->attachments();
        Storage::fake('public');
    });

    function chatWithAttachment(): array
    {
        $auth = User::factory()->create();
        $peer = User::factory()->create();
        $conversation = $auth->createConversationWith($peer);

        chatAs($auth, $conversation)
            ->set('files', [UploadedFile::fake()->create('report.pdf', 20, 'application/pdf')])
            ->call('sendMessage');

        return [$auth, $peer, $conversation, $conversation->messages()->latest('id')->first()];
    }

    test('a participant can download from the actions menu', function () {
        [, $peer, $conversation, $message] = chatWithAttachment();

        chatAs($peer, $conversation)
            ->assertSeeHtml('dusk="download_attachment_button"')
            ->assertDontSeeHtml('dusk="copy_message_button"')
            ->assertDontSeeHtml('dusk="edit_message_button"')
            ->call('downloadMessageAttachment', encrypt($message->id))
            ->assertFileDownloaded('report.pdf');
    });

    test('a missing stored file returns the same 404 for either download action', function (string $action) {
        [, $peer, $conversation, $message] = chatWithAttachment();
        $attachment = $message->attachment;
        Storage::disk('public')->delete($attachment->file_path);
        $id = $action === 'download' ? $attachment->getKey() : $message->getKey();

        chatAs($peer, $conversation)->call($action, encrypt($id))->assertStatus(404);
    })->with(['download', 'downloadMessageAttachment']);

    test('download responses use a plain file name for imported attachments', function (string $name, string $expected) {
        [, $peer, $conversation, $message] = chatWithAttachment();
        $message->attachment->update(['original_name' => $name]);

        chatAs($peer, $conversation)
            ->call('downloadMessageAttachment', encrypt($message->id))
            ->assertFileDownloaded($expected);
    })->with([
        ['exports/Report 1.pdf', 'Report 1.pdf'],
        ['exports\\report.pdf', 'report.pdf'],
        ["Q4\r\nreport.pdf", 'Q4report.pdf'],
        ['Ataskaita ą.pdf', 'Ataskaita ą.pdf'],
        ['Отчёт.pdf', 'Отчёт.pdf'],
        ['documents/', 'attachment'],
    ]);

    test('an image, which has no download button of its own, downloads from the menu', function () {
        $auth = User::factory()->create();
        $conversation = $auth->createConversationWith(User::factory()->create());

        chatAs($auth, $conversation)
            ->set('media', [UploadedFile::fake()->image('photo.png', 40, 30)])
            ->call('sendMessage');

        $message = $conversation->messages()->latest('id')->first();
        $stored = Storage::disk('public')->get($message->attachment->file_path);

        chatAs($auth, $conversation)
            ->assertSeeHtml('dusk="download_attachment_button"')
            ->call('downloadMessageAttachment', encrypt($message->id))
            ->assertFileDownloaded('photo.png', $stored);
    });

    test('an attachment of another conversation cannot be downloaded', function () {
        [, , , $message] = chatWithAttachment();
        $outsider = User::factory()->create();
        $own = $outsider->createConversationWith(User::factory()->create());

        chatAs($outsider, $own)->call('downloadMessageAttachment', encrypt($message->id))->assertStatus(404);
    });
});

describe('realtime', function () {
    beforeEach(fn () => enableMessageActions());

    test('the chat listens for edits and reactions only when they are enabled', function () {
        [$auth, , $conversation] = privateChatWithMessage();
        $updated = 'echo-private:test.conversation.'.$conversation->id.',.'.MessageUpdated::class;
        $reacted = 'echo-private:test.conversation.'.$conversation->id.',.'.MessageReactionUpdated::class;

        expect(chatAs($auth, $conversation)->instance()->getListeners())->toHaveKeys([$updated, $reacted]);

        testPanelProvider()->editMessageAction(false)->messageReactions(false);

        expect(chatAs($auth, $conversation)->instance()->getListeners())->not->toHaveKey($updated)->not->toHaveKey($reacted);
    });

    test('the other participant sees an edit of an old message', function () {
        [$auth, $peer, $conversation, $message] = privateChatWithMessage();
        $component = chatAs($peer, $conversation)->assertSee('Original text');

        $this->travel(5)->minutes();
        $message->editBody('Changed much later');

        $component->call('refreshChangedMessage', ['message' => ['id' => $message->id, 'conversation_id' => $conversation->id]])
            ->assertSee('Changed much later')
            ->assertDispatched('refresh');
    });
});
