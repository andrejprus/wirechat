<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Livewire\Livewire;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Tests\Support\IslandRequest;
use Wirechat\Wirechat\Tests\Support\LivewireProbe;
use Wirechat\Wirechat\Tests\Support\PerformanceFixtures;

beforeEach(function () {
    Queue::fake();
    Storage::fake(Wirechat::storage()->disk());
    testPanelProvider()->attachments()->mediaAttachments()->fileAttachments()->messageReactions();
    $this->actingAs($me = User::factory()->create());
    $group = $me->createGroup('Preview group');
    $peer = $group->addParticipant(User::factory()->create(['name' => 'Preview Author']));
    PerformanceFixtures::messages($peer, 40);
    $this->group = $group;
    $this->target = $group->messages()->latest('id')->firstOrFail();
    $this->other = $group->messages()->latest('id')->skip(1)->firstOrFail();
    $this->previewChat = fn (bool $widget = false) => Livewire::test(Chat::class, ['conversation' => $group->id, 'widget' => $widget]);
});

it('limits selecting, replacing and cancelling a reply to the preview on an ordinary request', function (bool $widget) {
    $chat = ($this->previewChat)($widget);
    $children = $chat->snapshot['memo']['children'];
    $probe = app(LivewireProbe::class);
    foreach ([$this->target, $this->other, null] as $i => $message) {
        $call = $message ? ['method' => 'setReply', 'params' => [encrypt($message->id)]] : ['method' => 'removeReply', 'params' => []];
        [, $metrics] = $probe->measure(fn () => $chat->update([$call], $i === 0 ? ['body' => "Draft\nkept"] : []));
        $chat->assertSet('body', "Draft\nkept")->assertHasNoErrors();
        expect($chat->get('replyMessage')?->id)->toBe($message?->id)
            ->and($chat->effects)->not->toHaveKey('html')
            ->and($chat->effects['islandFragments'])->toHaveCount(1)
            ->and($chat->snapshot['memo']['children'])->toBe($children)
            ->and($metrics['root_renders'])->toBe(0)
            ->and($metrics['island_renders'])->toBe(1)
            ->and($metrics['mounts'])->toBe(0)
            ->and($metrics['views'])->not->toHaveKeys(['livewire.chat.chat', 'livewire.chat.partials.body', 'livewire.chat.partials.header', 'livewire.chat.partials.message']);
        $html = $chat->effects['islandFragments'][0];
        expect($html)->toContain('name=composer-previews|')->not->toContain('data-message-id=', '<textarea');
        if ($message) {
            $chat->assertDispatched('focus-input-field');
            expect($html)->toContain('Preview Author', $message->body);
        }
        if ($i > 0) {
            expect($html)->not->toContain($this->target->body);
        }
        if ($message === null) {
            expect($html)->not->toContain('Preview Author', $this->other->body);
        }
    }
})->with([false, true]);

it('refreshes an edited row before showing a preview or jumping without a broadcast', function (string $operation) {
    testPanelProvider()->broadcasting(false);
    $chat = ($this->previewChat)();
    $this->target->editBody('Changed elsewhere');
    $chat->call($operation, $operation === 'setReply' ? encrypt($this->target->id) : $this->target->id);

    expect($chat->effects)->toHaveKey('html')->not->toHaveKey('islandFragments')
        ->and($chat->effects['html'])->toContain('Changed elsewhere')->not->toContain('Sample 39');
    $chat->call('removeReply');
    expect($chat->effects)->not->toHaveKey('html')->toHaveKey('islandFragments');
})->with(['setReply', 'jumpToMessage']);

it('uses a coordinated render when replying and sending together and after selecting a reply', function (bool $bundled) {
    $chat = ($this->previewChat)();
    $reply = ['method' => 'setReply', 'params' => [encrypt($this->target->id)]];
    if (! $bundled) {
        $chat->update([$reply]);
        $chat->call('$refresh');
        expect($chat->effects['html'])->toContain('Preview Author', 'Cancel reply');
    }
    $send = ['method' => 'sendMessage', 'params' => []];
    $chat->update($bundled ? [$reply, $send] : [$send], ['body' => 'Sent reply'])
        ->assertHasNoErrors()->assertSet('replyMessage', null)->assertDispatched('refresh');
    expect($chat->effects)->not->toHaveKey('islandFragments')
        ->and($chat->effects['html'])->toContain('Sent reply')->not->toContain('Cancel reply')
        ->and($this->group->messages()->where('body', 'Sent reply')->sole()->reply_id)->toBe($this->target->id);
})->with([false, true]);

it('renders completed and removed temporary files separately and clears previews when sending', function () {
    $chat = ($this->previewChat)();
    $chat->set('files', [UploadedFile::fake()->create('draft.pdf', 2, 'application/pdf')])->assertHasNoErrors();
    expect($chat->effects)->not->toHaveKey('html')
        ->and($chat->effects['islandFragments'][0])->toContain('draft.pdf');
    $file = $chat->get('files')[0];
    $chat->call('_removeUpload', 'files', $file->getFilename())->assertSet('files', []);
    expect($chat->effects)->not->toHaveKey('html')
        ->and($chat->effects['islandFragments'][0])->not->toContain('draft.pdf');
    $chat->set('media', [UploadedFile::fake()->image('photo.png')])->assertHasNoErrors();
    expect($chat->effects)->not->toHaveKey('html')
        ->and($chat->effects['islandFragments'][0])->toContain('photo.png');
    $chat->call('sendMessage')->assertHasNoErrors()->assertSet('media', []);
    expect($chat->effects)->toHaveKey('html')->not->toHaveKey('islandFragments')
        ->and($chat->effects['html'])->not->toContain('Remove photo.png');
});

it('does not duplicate an explicitly targeted preview', function () {
    $chat = ($this->previewChat)();
    IslandRequest::call($chat, 'composer-previews', 'setReply', [encrypt($this->target->id)]);
    expect($chat->effects)->not->toHaveKey('html')
        ->and($chat->effects['islandFragments'])->toHaveCount(1)
        ->and($chat->effects['islandFragments'][0])->toContain($this->target->body);
});

it('falls back to the full root for a published footer without the boundary', function () {
    View::prependNamespace('wirechat', dirname(__DIR__, 2).'/Fixtures/PublishedFooter');
    $chat = ($this->previewChat)();
    expect($chat->snapshot['memo']['islands'])->toBeEmpty();
    $chat->call('setReply', encrypt($this->target->id));
    expect($chat->effects)->not->toHaveKey('islandFragments')
        ->and($chat->effects['html'])->toContain('Published response '.$this->target->body, 'data-message-id=');
    $chat->call('removeReply');
    expect($chat->effects['html'])->toContain('Published response none');
});

it('keeps subclass render overrides in charge of the whole view', function () {
    $chat = Livewire::test(HostPreviewChat::class, ['conversation' => $this->group->id, 'panel' => testPanelProvider()->getId()]);
    $chat->call('setReply', encrypt($this->target->id));
    expect($chat->effects)->toHaveKey('html')->not->toHaveKey('islandFragments')
        ->and($chat->effects['html'])->toContain('data-message-id=', 'Cancel reply')
        ->and($chat->instance()->renderedByHost())->toBeTrue();
});

class HostPreviewChat extends Chat
{
    private bool $rendered = false;

    public function render()
    {
        $this->rendered = true;

        return view('wirechat::livewire.chat.chat');
    }

    public function renderedByHost(): bool
    {
        return $this->rendered;
    }
}
