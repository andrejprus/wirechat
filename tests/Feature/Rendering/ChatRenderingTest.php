<?php

use App\Models\Admin;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Tests\Support\IslandRequest;
use Wirechat\Wirechat\Tests\Support\LivewireProbe;
use Wirechat\Wirechat\Tests\Support\PerformanceFixtures;

beforeEach(function () {
    Queue::fake();
    Storage::fake(Wirechat::storage()->disk());
    testPanelProvider()->attachments()->messageReactions()->editMessageAction()->deleteMessageActions()->liveUpdates();
    $this->owner = User::factory()->create();
    $this->member = User::factory()->create();
    $this->actingAs($this->member);
    $this->room = $this->owner->createGroup('Rendering');
    $this->actor = $this->room->addParticipant($this->member);
    PerformanceFixtures::messages($this->actor, 35);
    $this->id = $this->room->messages()->latest('id')->value('id');
    $this->messageEvent = ['message' => ['conversation_id' => $this->room->id, 'id' => $this->id]];
    $this->chatScreen = fn () => Livewire::test(Chat::class, ['conversation' => $this->room->id, 'widget' => true]);
});

it('sends the history controller once and one encrypted action argument per interactive row', function () {
    $chat = ($this->chatScreen)();
    expect($chat->html())->toContain('wirechatHistory', 'loadOlderWithStableScroll');

    $chat->call('$refresh');
    $html = $chat->effects['html'];
    expect($html)->toContain('wirechatHistory')->not->toContain('loadOlderWithStableScroll');
    expect($chat->effects)->not->toHaveKey('scripts');

    preg_match_all('/data-message-id="(\d+)"[^>]*data-message-token="([^"]+)"/', $html, $rows, PREG_SET_ORDER);
    expect($rows)->toHaveCount(10);
    foreach ($rows as [, $id, $token]) {
        expect((string) decrypt($token))->toBe($id)
            ->and(substr_count($html, $token))->toBe(1);
    }

    $chat->call('reactToMessage', $rows[0][2], testPanelProvider()->getReactionEmojis()[0]);
    $chat->call('setReply', $rows[0][2]);
    expect($chat->effects['islandFragments'][0])->toContain('Cancel reply');
});

it('dispatches the scroll command without markup only for a standalone visible jump', function (bool $viaEvent) {
    $chat = ($this->chatScreen)();
    [, $metrics] = app(LivewireProbe::class)->measure(fn () => $viaEvent
        ? $chat->dispatch('open-attachment', messageId: $this->id)
        : $chat->call('jumpToMessage', $this->id));
    $chat->assertSet('anchorId', $this->id)->assertDispatched('scroll-to-message', id: $this->id);
    expect($metrics['total_html'])->toBe(0)->and($metrics['views'])->toBeEmpty();
    $chat->update([
        ['method' => 'jumpToMessage', 'params' => [$this->id]],
        ['method' => 'startEditingMessage', 'params' => [encrypt($this->id)]],
    ], ['body' => 'keep']);
    expect($chat->effects['html'])->toContain('edit-'.$this->id);
    $chat->call('jumpToMessage', 5)->assertSet('body', 'keep');
    expect($chat->effects['html'])->toContain('data-message-id="5"');
})->with([false, true]);

it('reconciles an edit, its validation and a selected quote after a remote deletion', function () {
    $chat = ($this->chatScreen)()->set('body', 'Draft')
        ->call('startEditingMessage', encrypt($this->id))
        ->update([['method' => 'updateMessage', 'params' => []]], ['editBody' => ''])
        ->assertHasErrors('editBody')
        ->call('setReply', encrypt($this->id))->assertHasErrors('editBody');
    expect($chat->effects)->not->toHaveKey('html');
    $this->room->messages()->findOrFail($this->id)->forceDelete();
    $chat->call('removeDeletedMessage', $this->messageEvent)
        ->assertSet('replyMessage', null)->assertSet('editingMessageId', null)->assertSet('editBody', '')
        ->assertSet('body', 'Draft')->assertHasNoErrors();
    expect($chat->effects['html'])->not->toContain('Cancel reply', 'edit-'.$this->id, 'data-message-id="'.$this->id.'"');
});

it('renders a changed window when a standalone preview action coincides with a deletion', function () {
    $chat = ($this->chatScreen)()->call('setReply', encrypt($this->id));
    $this->room->messages()->findOrFail($this->id)->deleteFor($this->member);
    $chat->call('setReply', encrypt($this->id - 1));
    expect($chat->effects)->not->toHaveKey('islandFragments')
        ->and($chat->effects['html'])->toContain('Cancel reply')->not->toContain('data-message-id="'.$this->id.'"');
});

it('preserves active edits and unrelated validation through preview and upload changes', function () {
    $chat = ($this->chatScreen)()->set('body', 'Save the draft')
        ->call('startEditingMessage', encrypt($this->id))
        ->update([['method' => 'updateMessage', 'params' => []]], ['editBody' => ''])
        ->assertHasErrors('editBody');
    $chat->call('_uploadErrored', 'files', json_encode(['errors' => ['files.0' => ['Test upload rejected']]]), false)
        ->assertHasErrors(['files', 'editBody']);
    expect($chat->effects['html'])->toContain('role="alert"', 'Test upload rejected');
    $chat->call('setReply', encrypt($this->id))->assertHasErrors(['files', 'editBody']);
    expect($chat->effects['islandFragments'][0])->toContain('Test upload rejected');
    $chat->call('resetAttachmentErrors')->assertHasNoErrors('files')->assertHasErrors('editBody');
    expect($chat->effects['islandFragments'][0])->not->toContain('Test upload rejected');
    $chat->call('cancelEditingMessage')->assertHasNoErrors()->assertSet('body', 'Save the draft');
});

it('keeps current permissions and the live signature in sync when posting becomes restricted', function () {
    $chat = ($this->chatScreen)()->call('setReply', encrypt($this->id));
    $signature = $chat->get('liveSignature');
    $this->room->group->forceFill(['allow_members_to_send_messages' => false])->save();
    $chat->call('removeReply');
    expect($chat->effects)->not->toHaveKey('islandFragments')
        ->and($chat->effects['html'])->toContain(__('wirechat::chat.labels.only_admins_can_send'))
        ->not->toContain('name="message"', 'Cancel reply', 'dusk="message_reaction_picker"')
        ->and($chat->get('liveSignature'))->not->toBe($signature);
    $chat->call('syncLiveState', ['permissions']);
    expect($chat->effects)->not->toHaveKeys(['html', 'islandFragments']);
    $chat->call('sendMessage')->assertForbidden();
});

it('keeps validation attached to its own form through a failed upload, edit and retry', function () {
    testPanelProvider()->maxMessageLength(8);
    $chat = ($this->chatScreen)()
        ->call('startEditingMessage', encrypt($this->id))
        ->update([['method' => 'updateMessage', 'params' => []]], ['editBody' => ''])
        ->assertHasErrors('editBody')
        ->update([['method' => 'sendMessage', 'params' => []]], ['body' => 'A very long message'])
        ->assertHasErrors(['body', 'editBody'])->assertSet('body', 'A very long message');
    expect($chat->effects['html'])->toContain('aria-invalid="true"', 'aria-describedby="wc-body-error-', 'aria-describedby="wc-edit-error-');
    $chat->call('_uploadErrored', 'files', null, false)->assertHasErrors(['files', 'editBody', 'body']);
    $chat->call('removeReply')->assertHasErrors(['files', 'editBody', 'body']);
    expect($chat->effects)->not->toHaveKey('html')
        ->and($chat->effects['islandFragments'][0])->toContain('role="alert"')->not->toContain('wc-body-error-', 'wc-edit-error-');
    $chat->update([['method' => 'updateMessage', 'params' => []]], ['editBody' => 'Changed'])
        ->assertHasErrors(['files', 'body'])->assertHasNoErrors('editBody');
    $chat->update([['method' => 'sendMessage', 'params' => []]], ['body' => 'Retry'])->assertHasNoErrors();
    expect($chat->effects['html'])->not->toContain('wc-body-error-', 'wc-edit-error-')
        ->and($this->room->messages()->where('body', 'Retry')->count())->toBe(1);
});

it('does not strand disabled panel controls on a preview action', function () {
    $chat = ($this->chatScreen)()->call('setReply', encrypt($this->id));
    testPanelProvider()->messageReactions(false)->editMessageAction(false)
        ->attachments(false)->fileAttachments(false)->mediaAttachments(false);
    $chat->call('removeReply');
    expect($chat->effects)->toHaveKey('html')->not->toHaveKey('islandFragments')
        ->and($chat->effects['html'])->not->toContain('dusk="message_reaction_picker"', 'dusk="edit_message_button"', 'dusk="upload-trigger-button"');
});

it('authorizes every preview access and gracefully closes stale widgets on passive updates', function (string $loss, bool $passive) {
    $chat = ($this->chatScreen)()->call('setReply', encrypt($this->id));
    match ($loss) {
        'removed' => $this->actor->removeByAdmin($this->owner),
        'banned' => $this->actor->banByAdmin($this->owner),
        'deleted' => $this->room->delete(),
    };
    if (! $passive) {
        IslandRequest::call($chat, 'composer-previews', 'removeReply')->assertForbidden();

        return;
    }
    IslandRequest::call($chat, 'composer-previews')->assertOk()->assertDispatched('close-chat');
    expect($chat->effects)->not->toHaveKey('html')
        ->and(implode('', $chat->effects['islandFragments'] ?? []))->not->toContain('Cancel reply', 'Sample 34');
})->with(['removed', 'banned', 'deleted'])->with([true, false]);

it('rejects a changed guard identity or missing user before rendering a named region', function (bool $logout) {
    $chat = ($this->chatScreen)();
    $logout ? Auth::logout() : $this->actingAs(Admin::factory()->create(['id' => $this->member->id]));
    IslandRequest::call($chat, 'composer-previews')->assertStatus($logout ? 401 : 403);
    expect($chat->effects)->toBeEmpty();
})->with([false, true]);

it('keeps a temporary file and draft through incoming and duplicate events', function () {
    $chat = ($this->chatScreen)()->set('files', [UploadedFile::fake()->create('kept.pdf', 2, 'application/pdf')]);
    $incoming = $this->owner->sendMessageTo($this->room, 'New arrival');
    $event = ['message' => ['conversation_id' => $this->room->id, 'id' => $incoming->id]];
    $chat->update([['method' => 'appendNewMessage', 'params' => [$event]]], ['body' => 'Kept']);
    expect($chat->effects['html'])->toContain('New arrival', 'kept.pdf');
    $chat->call('appendNewMessage', $event)->assertSet('body', 'Kept')->assertCount('files', 1);
    expect($chat->effects)->not->toHaveKeys(['html', 'islandFragments']);
});
