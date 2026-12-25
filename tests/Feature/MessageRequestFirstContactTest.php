<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Wirechat\Wirechat\Events\NotifyParticipant;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\Send;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\AddMembers;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Members;
use Wirechat\Wirechat\Livewire\Chats\Requests;
use Wirechat\Wirechat\Livewire\New\Group as NewGroup;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Models\MessageRequest;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelRegistry;

beforeEach(function () {
    // The dialogs answer 403 while the panel has their action off.
    testPanelProvider()->createChatAction()->createGroupAction();
    Storage::fake(Wirechat::storage()->disk());
    Queue::fake();
    testPanelProvider()->registerRoutes(true);
    testPanelProvider()->attachments()->groupInvitations()->downloadAttachmentAction()->deleteMessageActions()->editMessageAction();
    testPanelProvider()->messageRequests(true)->heart();
});

function firstContactPair(string $recipientName = 'Riley Recipient'): array
{
    $sender = User::factory()->create(['name' => 'Sasha Sender']);
    $recipient = User::factory()->create(['name' => $recipientName]);

    return [$sender, $recipient, $sender->sendMessageRequestTo($recipient)];
}

function firstContactChat(User $user, Conversation $conversation)
{
    return Livewire::actingAs($user)->test(Chat::class, ['conversation' => $conversation->id, 'panel' => testPanelProvider()->getId()]);
}

function sentCount(Conversation $conversation): int
{
    return $conversation->messages()->withoutGlobalScopes()->whereNull('deleted_at')->count();
}

function sendPendingImage(User $sender, Conversation $conversation)
{
    firstContactChat($sender, $conversation)
        ->set('media', [UploadedFile::fake()->image('secret-photo.png')])
        ->call('sendMessage')
        ->assertHasNoErrors();

    return Wirechat::attachmentModelClass()::query()->latest('id')->firstOrFail();
}

function groupWithInvite(User $owner): array
{
    $group = $owner->createGroup('Circle');
    $invite = $group->group->inviteLinks()->create([
        'panel_id' => testPanelProvider()->getId(),
        'created_by_id' => $owner->getKey(),
        'created_by_type' => $owner->getMorphClass(),
        'token' => Invite::generateToken(),
        'is_primary' => true,
    ]);

    return [$group, $invite];
}

function addMembersAs(User $user, Conversation $group)
{
    return Livewire::actingAs($user)->test(AddMembers::class, ['conversation' => $group, 'panel' => testPanelProvider()->getId()]);
}

/* Groups: contacts only */

test('a stranger or a pending request cannot be added to an existing group', function (bool $pending) {
    $owner = User::factory()->create();
    $stranger = User::factory()->create(['name' => 'Stran Ger']);
    $pending && $owner->sendMessageRequestTo($stranger);
    [$group] = groupWithInvite($owner);
    $message = __('wirechat::chat.group.add_members.messages.group_add_contacts_only_invite', ['member' => 'Stran Ger']);

    addMembersAs($owner, $group)
        ->set('search', 'Stran')
        ->assertSee(__('wirechat::chat.group.add_members.messages.contacts_only_label'))
        ->call('toggleMember', $stranger->getKey(), $stranger->getMorphClass())
        ->assertDispatched('wirechat-toast', type: 'warning', message: $message)
        ->assertSet('selectedMembers', collect())
        ->call('save');

    expect($stranger->belongsToConversation($group))->toBeFalse();
})->with(['stranger' => false, 'pending request' => true]);

test('a contact can be added, and is rechecked on save', function () {
    $owner = User::factory()->create();
    $friend = User::factory()->create(['name' => 'Fran Friend']);
    $former = User::factory()->create(['name' => 'Fran Former']);
    $owner->createConversationWith($friend);
    $lapsed = $owner->createConversationWith($former);
    [$group] = groupWithInvite($owner);

    $component = addMembersAs($owner, $group)
        ->set('search', 'Fran')
        ->call('toggleMember', $former->getKey(), $former->getMorphClass());
    $lapsed->delete();
    $component->call('save')->assertDispatched('wirechat-toast', type: 'error');

    expect($former->belongsToConversation($group))->toBeFalse();

    addMembersAs($owner, $group)
        ->set('search', 'Fran')
        ->call('toggleMember', $friend->getKey(), $friend->getMorphClass())
        ->call('save');

    expect($friend->belongsToConversation($group))->toBeTrue();
});

test('a new group only takes contacts, also when the search is skipped', function () {
    $owner = User::factory()->create();
    $friend = User::factory()->create(['name' => 'Nico Friend']);
    $stranger = User::factory()->create(['name' => 'Nico Stranger']);
    $chat = $owner->createConversationWith($friend);

    Livewire::actingAs($owner)->test(NewGroup::class)
        ->set('search', 'Nico')
        ->call('addMember', $stranger->getKey(), $stranger->getMorphClass())
        ->assertDispatched('wirechat-toast', type: 'warning')
        ->assertSet('selectedMembers', collect());

    $component = Livewire::actingAs($owner)->test(NewGroup::class)
        ->set('name', 'Stale')
        ->set('search', 'Nico')
        ->call('addMember', $friend->getKey(), $friend->getMorphClass());
    $chat->delete();
    $component->call('create')->assertDispatched('wirechat-toast', type: 'error');

    expect(Wirechat::conversationModelClass()::withoutGlobalScopes()->where('type', 'group')->count())->toBe(0);
});

test('strangers can be added to groups when message requests are off', function () {
    testPanelProvider()->messageRequests(false);
    $owner = User::factory()->create();
    $stranger = User::factory()->create(['name' => 'Open Stranger']);
    [$group] = groupWithInvite($owner);

    addMembersAs($owner, $group)
        ->assertDontSee(__('wirechat::chat.group.add_members.messages.contacts_only_hint_invite'))
        ->set('search', 'Open')
        ->call('toggleMember', $stranger->getKey(), $stranger->getMorphClass())
        ->call('save');

    expect($stranger->belongsToConversation($group))->toBeTrue();
});

/* Attachments while pending */

test('a pending recipient gets a placeholder and no file until accepting', function () {
    [$sender, $recipient, $conversation] = firstContactPair();
    $attachment = sendPendingImage($sender, $conversation);

    firstContactChat($sender, $conversation)->assertSee($attachment->file_name, false);

    $component = firstContactChat($recipient, $conversation)
        ->assertSee(__('wirechat::chat.message_request.labels.attachment_hidden'))
        ->assertDontSee($attachment->file_name, false)
        ->assertDontSee('secret-photo')
        // The browser cannot change this property.
        ->tap(fn ($chat) => expect(fn () => $chat->set('canRespondToMessageRequest', false))
            ->toThrow(CannotUpdateLockedPropertyException::class))
        ->assertDontSee($attachment->file_name, false);

    expect(json_encode($component->snapshot))->not->toContain($attachment->file_name);

    firstContactChat($recipient, $conversation)->call('download', encrypt($attachment->id))->assertStatus(404);
    firstContactChat($recipient, $conversation)->call('downloadMessageAttachment', encrypt($attachment->attachable_id))->assertStatus(403);

    Livewire::actingAs($recipient)->test(Requests::class, ['panel' => testPanelProvider()->getId()])
        ->assertSee(__('wirechat::chats.labels.attachment'))
        ->assertDontSee($attachment->file_name, false);

    firstContactChat($recipient, $conversation)->call('acceptMessageRequest');

    firstContactChat($recipient, $conversation)
        ->assertSee($attachment->file_name, false)
        ->call('download', encrypt($attachment->id))
        ->assertFileDownloaded('secret-photo.png');
});

test('the notification payload carries the file only after accepting or with requests off', function (bool $requests) {
    Event::fake([NotifyParticipant::class]);
    [$sender, $recipient, $conversation] = firstContactPair();
    $attachment = sendPendingImage($sender, $conversation);
    $message = Wirechat::messageModelClass()::findOrFail($attachment->attachable_id);
    testPanelProvider()->messageRequests($requests);

    $payload = fn () => json_encode((new NotifyParticipant($recipient, $message->fresh(), testPanelProvider()->getId()))->broadcastWith());

    if ($requests) {
        expect($payload())->not->toContain($attachment->file_name);
        $conversation->acceptMessageRequestFor($recipient, $recipient);
    }

    expect($payload())->toContain($attachment->file_name);
})->with([true, false]);

test('delete for me keeps a pending message for the recipient', function () {
    [$sender, $recipient, $conversation] = firstContactPair();
    $chat = firstContactChat($sender, $conversation);
    $chat->set('body', 'one')->call('sendMessage');
    $message = $conversation->messages()->withoutGlobalScopes()->sole();

    $chat->call('deleteForMe', encrypt($message->id));

    $conversation->refresh()->acceptMessageRequestFor($recipient, $recipient);
    $this->actingAs($recipient);

    expect($conversation->messages()->pluck('id')->all())->toBe([$message->id]);
});

/* Message limit while pending */

test('a sender is limited while the request is pending, and deleting does not free a slot', function () {
    [$sender, $recipient, $conversation] = firstContactPair();
    $chat = firstContactChat($sender, $conversation);
    $chat->set('body', 'one')->call('sendMessage')->set('body', 'two')->call('sendMessage')->call('sendLike');

    $messages = $conversation->messages()->withoutGlobalScopes()->orderBy('id')->get();
    $chat->call('deleteForEveryone', encrypt($messages[0]->id))->call('deleteForMe', encrypt($messages[1]->id));

    expect(Wirechat::messageModelClass()::withoutGlobalScopes()->find($messages[0]->id))->toBeNull();

    $limit = __('wirechat::chat.message_request.messages.pending_limit', ['limit' => 3, 'remaining' => 0]);

    $chat->set('body', 'four')->call('sendMessage')
        ->assertDispatched('wirechat-toast', type: 'warning', message: $limit)
        ->assertSet('body', 'four')
        ->call('sendLike')
        ->assertDispatched('wirechat-toast', type: 'warning', message: $limit);

    // Deleted for everyone is gone, deleted for the sender is kept for the recipient, the like was refused.
    expect(sentCount($conversation))->toBe(2);
});

test('a changed edit uses a slot and is refused at the limit', function () {
    [$sender, , $conversation] = firstContactPair();
    $chat = firstContactChat($sender, $conversation);
    $chat->set('body', 'one')->call('sendMessage');
    $message = $conversation->messages()->withoutGlobalScopes()->sole();
    $edit = fn (string $body) => $chat->call('startEditingMessage', encrypt($message->id))->set('editBody', $body)->call('updateMessage');

    $edit('one');
    $edit('two');
    $edit('three');
    $edit('four')
        ->assertDispatched('wirechat-toast', type: 'warning')
        ->assertSet('editingMessageId', $message->id);

    expect($message->fresh()->body)->toBe('three');
});

test('edits are free after accepting and with requests off', function (string $case) {
    testPanelProvider()->maxPendingRequestMessages(1);
    [$sender, $recipient, $conversation] = firstContactPair();
    $chat = firstContactChat($sender, $conversation);
    $chat->set('body', 'one')->call('sendMessage');
    $message = $conversation->messages()->withoutGlobalScopes()->sole();

    $case === 'requests off'
        ? testPanelProvider()->messageRequests(false)
        : $conversation->acceptMessageRequestFor($recipient, $recipient);

    firstContactChat($sender, $conversation)
        ->call('startEditingMessage', encrypt($message->id))->set('editBody', 'changed')->call('updateMessage');

    expect($message->fresh()->body)->toBe('changed');
})->with(['requests off', 'accepted']);

test('a group search reads contacts once and each setting once', function () {
    $owner = User::factory()->create();
    User::factory()->count(4)->sequence(fn ($sequence) => ['name' => 'Queried '.$sequence->index])->create();
    [$group] = groupWithInvite($owner);
    $component = addMembersAs($owner, $group);

    DB::enableQueryLog();
    $component->set('search', 'Queried');
    $queries = collect(DB::getQueryLog())->pluck('query');

    $settings = Wirechat::settingModel()->getTable();
    $contacts = $queries->filter(fn (string $sql): bool => str_starts_with($sql, 'select "participantable_type", "participantable_id"'));

    // The settings of all results come from one query.
    expect($queries->filter(fn (string $sql): bool => str_contains($sql, 'from "'.$settings.'"')))->toHaveCount(1)
        ->and($contacts)->toHaveCount(1);
});

test('deleting the chat does not reset the limit', function () {
    [$sender, $recipient, $conversation] = firstContactPair();
    firstContactChat($sender, $conversation)->call('sendLike')->call('sendLike')->call('sendLike');

    firstContactChat($sender, $conversation)->call('deleteConversation');
    $again = $sender->sendMessageRequestTo($recipient);
    firstContactChat($sender, $again)->call('sendLike');

    expect($again->getKey())->toBe($conversation->getKey())
        ->and(sentCount($conversation))->toBe(3)
        ->and(MessageRequest::query()->count())->toBe(1);
});

test('a batch that does not fit is refused before any file is stored', function () {
    [$sender, , $conversation] = firstContactPair();

    firstContactChat($sender, $conversation)
        ->set('media', [UploadedFile::fake()->image('a.png'), UploadedFile::fake()->image('b.png'), UploadedFile::fake()->image('c.png')])
        ->set('body', 'and a caption')
        ->call('sendMessage')
        ->assertDispatched('wirechat-toast', type: 'warning', message: __('wirechat::chat.message_request.messages.pending_limit', ['limit' => 3, 'remaining' => 3]));

    expect(sentCount($conversation))->toBe(0)
        ->and(Storage::disk(Wirechat::storage()->disk())->allFiles(Wirechat::storage()->attachmentsDirectory()))->toBe([]);
});

test('the limit follows the panel and is gone with requests off or after accepting', function (string $case) {
    testPanelProvider()->maxPendingRequestMessages(1);
    [$sender, $recipient, $conversation] = firstContactPair();
    $chat = firstContactChat($sender, $conversation);
    $chat->call('sendLike')->call('sendLike');

    expect(sentCount($conversation))->toBe(1);

    $case === 'requests off'
        ? testPanelProvider()->messageRequests(false)
        : $conversation->acceptMessageRequestFor($recipient, $recipient);

    firstContactChat($sender, $conversation)->call('sendLike')->call('sendLike');

    expect(sentCount($conversation))->toBe(3);
})->with(['requests off', 'accepted']);

/* Cooldown after a dismissal */

function dismissedPair(): array
{
    [$sender, $recipient, $conversation] = firstContactPair();
    $conversation->dismissMessageRequestFor($recipient, $recipient);

    return [$sender, $recipient];
}

test('a dismissed sender waits, but the other side can write first', function () {
    [$sender, $recipient] = dismissedPair();

    expect($sender->sendMessageRequestTo($recipient))->toBeNull()
        ->and($recipient->sendMessageRequestTo($sender))->not->toBeNull()
        ->and($sender->sendMessageRequestTo($recipient))->not->toBeNull();
});

test('the cooldown follows the panel and is gone with requests off', function (string $case) {
    [$sender, $recipient] = dismissedPair();

    $case === 'requests off'
        ? testPanelProvider()->messageRequests(false)
        : testPanelProvider()->messageRequestCooldownDays(0);

    expect($sender->sendMessageRequestTo($recipient))->not->toBeNull();
})->with(['requests off', 'no cooldown']);

test('messaging a group member during the cooldown shows a notice', function () {
    [$sender, $recipient] = dismissedPair();
    [$group] = groupWithInvite($sender);
    $participant = $group->addParticipant($recipient);

    Livewire::actingAs($sender)->test(Members::class, ['conversation' => $group, 'panel' => testPanelProvider()->getId()])
        ->call('sendMessage', $participant->getKey())
        ->assertOk()
        ->assertDispatched('wirechat-toast', type: 'warning', message: __('wirechat::chat.message_request.messages.unavailable'));

    expect(MessageRequest::query()->pending()->count())->toBe(0);
});

test('sending an invite link skips capped and cooling-down recipients and counts real sends', function () {
    [$sender, $dismisser] = dismissedPair();
    $full = User::factory()->create(['name' => 'Riley Full']);
    $fresh = User::factory()->create(['name' => 'Riley Fresh']);
    $fullThread = $sender->sendMessageRequestTo($full);
    firstContactChat($sender, $fullThread)->call('sendLike')->call('sendLike')->call('sendLike');
    [$group, $invite] = groupWithInvite($sender);

    $component = Livewire::actingAs($sender)
        ->test(Send::class, ['conversation' => $group, 'invite' => $invite, 'panel' => testPanelProvider()->getId()]);

    foreach ([[$dismisser, 'Riley Recipient'], [$full, 'Riley Full'], [$fresh, 'Riley Fresh']] as [$member, $name]) {
        $component->set('search', $name)->call('toggleMember', $member->getKey(), $member->getMorphClass());
    }

    // The toast shows one message at a time, so both counts have to arrive together.
    $component->call('save')
        ->assertDispatched('wirechat-toast', type: 'warning', message: __('wirechat::chat.group.invite_link.send_via_chat.messages.sent_success', ['count' => 1])
            .' '.__('wirechat::chat.message_request.messages.some_not_sent', ['count' => 2]))
        ->assertNotDispatched('wirechat-toast', type: 'success');

    expect(sentCount($fullThread))->toBe(3)
        ->and(MessageRequest::query()->pending()->count())->toBe(2);
});

test('a group cover in an invite message stays hidden until accepting', function () {
    [$sender, $recipient, $conversation] = firstContactPair();
    $group = $sender->createGroup('Covered', null, UploadedFile::fake()->image('cover.png'));
    $invite = $group->group->inviteLinks()->create([
        'panel_id' => testPanelProvider()->getId(),
        'created_by_id' => $sender->getKey(),
        'created_by_type' => $sender->getMorphClass(),
        'token' => Invite::generateToken(),
        'is_primary' => true,
    ]);
    $sender->sendMessageTo($conversation, testPanelProvider()->inviteRouteIfRegistered($invite->token));
    $cover = $group->group->cover->file_name;

    firstContactChat($sender, $conversation)->assertSee($cover, false);
    firstContactChat($recipient, $conversation)->assertSee('Covered')->assertDontSee($cover, false);
});

/* Another panel chosen by the client */

/** A second panel the same users may use, without message requests. */
function openPanel(): Panel
{
    $panel = Panel::make()->id('open')->path('open')->attachments()->deleteMessageActions()->deleteChatAction()->heart();
    app(PanelRegistry::class)->register($panel);

    return $panel;
}

function attachmentUrl(Attachment $attachment, ?string $panel): string
{
    config(['wirechat.storage.protect_attachments' => true]);

    return route('wirechat.attachment', ['attachment' => $attachment->id, 'panel' => $panel]);
}

test('a pending recipient cannot fetch a file through any panel', function (?string $panel) {
    openPanel();
    [$sender, $recipient, $conversation] = firstContactPair();
    $attachment = sendPendingImage($sender, $conversation);
    $url = attachmentUrl($attachment, $panel);

    $this->actingAs($recipient)->get($url)->assertNotFound();
    $this->actingAs($sender)->get($url)->assertOk();

    $conversation->acceptMessageRequestFor($recipient, $recipient);

    $this->actingAs($recipient)->get($url)->assertOk();
})->with(['requests on' => 'test', 'requests off' => 'open', 'unknown' => 'nope', 'none' => null]);

test('a pending recipient who was made a member gets no file through any panel', function (?string $panel) {
    openPanel();
    [$sender, $recipient, $conversation] = firstContactPair();
    $attachment = sendPendingImage($sender, $conversation);
    // Only host code can reach this state: the request is still pending.
    $conversation->addParticipant($recipient);

    $this->actingAs($recipient)->get(attachmentUrl($attachment, $panel))->assertNotFound();

    Livewire::actingAs($recipient)->test(Chat::class, ['conversation' => $conversation->id, 'panel' => 'open'])
        ->assertDontSee($attachment->file_name, false)
        ->call('download', encrypt($attachment->id))
        ->assertStatus(404);
})->with(['requests on' => 'test', 'requests off' => 'open', 'unknown' => 'nope', 'none' => null]);

test('the pending limit holds in a panel without message requests', function () {
    openPanel();
    testPanelProvider()->maxPendingRequestMessages(2);
    [$sender, , $conversation] = firstContactPair();
    $chat = Livewire::actingAs($sender)->test(Chat::class, ['conversation' => $conversation->id, 'panel' => 'open']);

    $chat->call('sendLike')->call('sendLike')->call('sendLike')
        ->set('body', 'more')->call('sendMessage')
        ->assertDispatched('wirechat-toast', type: 'warning');

    expect(sentCount($conversation))->toBe(2);
});

test('sending an invite link from a panel without message requests keeps the pending limit', function () {
    openPanel()->registerRoutes(true)->groupInvitations()->searchableAttributes(['name']);
    // The routes of the other panels are registered when the application boots.
    Route::get('/open/invites/{token}', fn () => null)->name('wirechat.open.invite.show');
    Route::getRoutes()->refreshNameLookups();
    [$sender, $full] = [User::factory()->create(), User::factory()->create(['name' => 'Riley Full'])];
    $thread = $sender->sendMessageRequestTo($full);
    firstContactChat($sender, $thread)->call('sendLike')->call('sendLike')->call('sendLike');
    [$group] = groupWithInvite($sender);
    $invite = $group->group->inviteLinks()->create([
        'panel_id' => 'open',
        'created_by_id' => $sender->getKey(),
        'created_by_type' => $sender->getMorphClass(),
        'token' => Invite::generateToken(),
        'is_primary' => true,
    ]);

    Livewire::actingAs($sender)->test(Send::class, ['conversation' => $group, 'invite' => $invite, 'panel' => 'open'])
        ->set('search', 'Riley Full')
        ->call('toggleMember', $full->getKey(), $full->getMorphClass())
        ->assertCount('selectedMembers', 1)
        ->call('save')
        ->assertDispatched('wirechat-toast', type: 'warning');

    expect(sentCount($thread))->toBe(3);
});

test('deleting the chat in a panel without message requests keeps the request', function () {
    openPanel();
    [$sender, $recipient, $conversation] = firstContactPair();
    firstContactChat($sender, $conversation)->call('sendLike')->call('sendLike')->call('sendLike');

    Livewire::actingAs($sender)->test(Chat::class, ['conversation' => $conversation->id, 'panel' => 'open'])
        ->call('deleteConversation');

    expect($sender->sendMessageRequestTo($recipient)->getKey())->toBe($conversation->getKey())
        ->and(sentCount($conversation))->toBe(3)
        ->and(MessageRequest::query()->count())->toBe(1);
});
