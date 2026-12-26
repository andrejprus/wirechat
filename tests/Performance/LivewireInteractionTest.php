<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Features\SupportFileUploads\FileUploadController;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Group\Info;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Members;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Livewire\Chats\Settings\Index;
use Wirechat\Wirechat\Livewire\Widgets\Wirechat as Widget;
use Wirechat\Wirechat\Tests\Support\LivewireProbe;
use Wirechat\Wirechat\Tests\Support\PerformanceFixtures;
use Wirechat\Wirechat\Tests\TestCase;

uses(TestCase::class);

// Each sample is one Testbench mount or update. Do not retain any content,
// identities, bindings, request payloads or component snapshots in the output.
it('measures a sequence of livewire interactions', function (int $dialogs, int $history, int $members) {
    PerformanceFixtures::guard();
    expect(config('session.driver'))->toBe('array');
    Queue::fake();
    Storage::fake(Wirechat::storage()->disk());
    testPanelProvider()->broadcasting()->liveUpdates()->editMessageAction()->messageReactions()
        ->deleteMessageActions()->maxGroupMembers(500);

    $this->travelTo('2026-06-30 12:00:00');
    fake()->seed(808);
    $me = User::factory()->create();
    $this->actingAs($me);
    PerformanceFixtures::dialogs($me, $dialogs);
    $group = $me->createGroup('History');
    PerformanceFixtures::members($group, $members);
    $author = $group->participants()->where('participantable_id', '!=', $me->getKey())->firstOrFail();
    $peer = $author->participantable;
    $probe = app(LivewireProbe::class);
    $results = [];
    $sample = function (string $name, Closure $request) use (&$results, $probe): Testable {
        [$result, $results[$name]] = $probe->measure($request);

        return $result->assertStatus(200)->assertHasNoErrors();
    };

    $mount = fn () => Livewire::test(Chat::class, ['conversation' => $group->getKey()]);
    $sample('empty', $mount);
    PerformanceFixtures::messages($author, $history);
    $group->touch();
    $list = $sample('list', fn () => Livewire::test(Chats::class));
    $sample('more', fn () => $list->call('loadMore'));
    $sample('search', fn () => $list->set('search', 'Peer 1'));
    $sample('clear search', fn () => $list->set('search', ''));
    $chat = $sample('open', $mount);
    $sample('older', fn () => $chat->call('loadOlder'));
    $first = $group->messages()->oldest('id')->value('id');
    $sample('jump', fn () => $chat->call('jumpToMessage', $first))->assertSet('canLoadNewer', true);
    $sample('newer', fn () => $chat->call('loadNewer'));
    $chat = $mount();
    $sample('send', fn () => $chat->update([['method' => 'sendMessage', 'params' => []]], ['body' => 'Synthetic send']));
    $message = $group->messages()->where('body', 'Synthetic send')->firstOrFail();
    $id = encrypt($message->getKey());
    $sample('start editing', fn () => $chat->call('startEditingMessage', $id));
    $sample('cancel editing', fn () => $chat->call('cancelEditingMessage'));
    $chat->call('startEditingMessage', $id);
    $sample('edit', fn () => $chat->update([['method' => 'updateMessage', 'params' => []]], ['editBody' => 'Edited']));
    expect($message->fresh()->body)->toBe('Edited');
    $sample('reaction', fn () => $chat->call('reactToMessage', $id, testPanelProvider()->getReactionEmojis()[0]));
    $sample('delete', fn () => $chat->call('deleteForEveryone', $id));
    $sample('info', fn () => Livewire::test(Info::class, ['conversation' => $group]));
    $sample('members', fn () => Livewire::test(Members::class, ['conversation' => $group]));
    $sample('settings', fn () => Livewire::test(Index::class));
    $widget = $sample('widget', fn () => Livewire::test(Widget::class));
    $sample('widget open', fn () => $widget->call('openChatWidget', $group->id));
    $sample('widget close', fn () => $widget->call('closeChatWidget'));
    $chat = $mount();
    $this->travel(2)->seconds();
    $incoming = $peer->sendMessageTo($group, 'Synthetic arrival');
    $event = ['message' => ['id' => $incoming->id, 'conversation_id' => $group->id]];
    $sample('incoming', fn () => $chat->call('appendNewMessage', $event))->assertSee('Synthetic arrival');
    $sample('duplicate', fn () => $chat->call('appendNewMessage', $event));
    $foreign = ['message' => ['id' => $incoming->id, 'conversation_id' => $group->id + 1]];
    $sample('foreign update', fn () => $chat->call('refreshChangedMessage', $foreign));
    $sample('foreign delete', fn () => $chat->call('removeDeletedMessage', $foreign));
    $sample('unchanged', fn () => $chat->call('syncLiveState', ['info']));
    $this->travel(2)->seconds();
    $peer->sendMessageTo($group, 'Synthetic catch-up');
    $sample('resync', fn () => $chat->call('resyncConversation'));
    expect($group->fresh()->getUnreadCountFor($me))->toBe(0)
        ->and($results['open']['mounts'])->toBeGreaterThan(0)
        ->and($results['open']['renders'])->toBeGreaterThan(0)
        ->and($results['unchanged']['renders'])->toBe(0);

    // Keep the historical dataset unchanged. Opt into attachments only for these calls.
    testPanelProvider()->attachments();
    $chat = $mount();
    $ids = $group->messages()->latest('id')->limit(2)->pluck('id');
    $sample('refresh', fn () => $chat->call('$refresh'));
    $sample('reply', fn () => $chat->call('setReply', encrypt($ids[0])));
    $sample('replace reply', fn () => $chat->call('setReply', encrypt($ids[1])));
    $sample('cancel reply', fn () => $chat->call('removeReply'));
    $sample('jump loaded', fn () => $chat->call('jumpToMessage', $ids[0]));
    $sample('reset attachment errors', fn () => $chat->call('resetAttachmentErrors'));
    $sample('start upload', fn () => $chat->call('_startUpload', 'files', [
        ['name' => 'example.pdf', 'size' => 1024, 'type' => 'application/pdf'],
    ], false));
    FileUploadConfiguration::storage();
    $upload = function () use ($chat, $sample) {
        $file = UploadedFile::fake()->create('example.pdf', 1, 'application/pdf');
        $paths = (new FileUploadController)->validateAndStore([$file], FileUploadConfiguration::disk());
        $sample($chat->get('files') ? 'add upload' : 'finish upload', fn () => $chat->call('_finishUpload', 'files', $paths, false));
    };
    $upload();
    $upload();
    $name = $chat->get('files')[0]->getFilename();
    $sample('remove upload', fn () => $chat->call('_removeUpload', 'files', $name));
    expect($chat->get('files'))->toHaveCount(1);
    $sample('send upload', fn () => $chat->call('sendMessage'))->assertSet('files', []);
    $sample('refresh event', fn () => $chat->dispatch('refresh'));

    if ($out = getenv('WIRECHAT_INTERACTIONS_OUT')) {
        $row = ['dialogs' => $dialogs, 'history' => $history, 'members' => $members, 'results' => $results];
        file_put_contents($out, json_encode($row, JSON_THROW_ON_ERROR)."\n", FILE_APPEND | LOCK_EX);
    }
})->with([[10, 50, 5], [100, 500, 50], [1000, 5000, 200]]);
