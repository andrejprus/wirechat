<?php

use App\Models\Admin;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Jobs\NotifyParticipants;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Queries\MessageHistory;
use Wirechat\Wirechat\Tests\Support\PerformanceFixtures;
use Wirechat\Wirechat\Tests\Support\QueryProbe;

beforeEach(function () {
    Queue::fake();
    $this->viewer = User::factory()->create();
    $this->group = $this->viewer->createGroup('History');
    $this->peer = $this->group->addParticipant(User::factory()->create());
    $this->actingAs($this->viewer);
});

it('keeps stable keys through tied boundaries, jumps and changes beyond the window', function () {
    PerformanceFixtures::messages($this->peer, 41);
    $this->group->messages()->update(['created_at' => now()->subMinute()]);
    $chat = Livewire::test(Chat::class, ['conversation' => $this->group->id]);
    $ids = fn () => $chat->get('loadedMessages')->collapse()->pluck('id')->all();
    expect($ids())->toBe(range(32, 41));
    $chat->assertSet('canLoadOlder', true)->assertSet('canLoadNewer', false)
        ->call('jumpToMessage', 21)->assertSet('canLoadOlder', true)->assertSet('canLoadNewer', true);
    expect($ids())->toBe(range(11, 31));

    $chat->call('loadOlder')->assertSet('canLoadOlder', false)->assertSet('canLoadMore', false);
    expect($ids())->toBe(range(1, 31));
    $chat->call('loadNewer')->assertSet('canLoadNewer', false);
    expect($ids())->toBe(range(1, 41));

    $chat->call('loadLatestWindow');
    $this->viewer->sendMessageTo($this->group, 'Just in');
    $chat->call('loadOlder')->assertSet('canLoadNewer', true);
    expect($ids())->toBe(range(22, 41));
    $chat->call('loadNewer')->assertSet('canLoadNewer', false)->assertSee('Just in');
    expect($ids())->toBe(range(22, 42));

    $chat->call('jumpToMessage', 12);
    $this->group->messages()->whereKey(1)->delete();
    $chat->call('loadNewer')->assertSet('canLoadOlder', false);
    expect($ids())->toBe(range(2, 32));
});

it('preserves the reply-only visibility exception and both instances of an in-window parent', function () {
    testPanelProvider()->messageReactions();
    PerformanceFixtures::messages($this->peer, 13);
    $parent = $this->group->messages()->findOrFail(1);
    $parent->delete();
    $this->group->messages()->whereKey([8, 9])->update(['reply_id' => 1]);
    $this->group->messages()->whereKey([10, 11])->update(['reply_id' => 7]);
    $this->group->messages()->findOrFail(7)->attachment()->create([
        'file_name' => 'file.txt', 'original_name' => 'file.txt', 'mime_type' => 'text/plain',
        'file_path' => 'attachments/file.txt', 'url' => '/storage/attachments/file.txt',
    ]);
    $this->group->messages()->findOrFail(9)->reactions()->create(['participant_id' => $this->peer->id, 'emoji' => '👍']);
    $chat = Livewire::test(Chat::class, ['conversation' => $this->group->id]);

    foreach (['$refresh', 'loadOlder'] as $action) {
        $chat->call($action);
        $messages = $chat->get('loadedMessages')->collapse()->keyBy('id');
        expect($messages->has(1))->toBeFalse()
            ->and($messages[8]->parent->trashed())->toBeTrue()
            ->and($messages[8]->parent)->toBe($messages[9]->parent)
            ->and($messages[9]->reactions->sole()->participant->relationLoaded('participantable'))->toBeTrue();
        foreach ([$messages[7], $messages[10]->parent, $messages[11]->parent] as $copy) {
            expect($copy->relationLoaded('attachment'))->toBeTrue()
                ->and($copy->attachment->file_name)->toBe('file.txt')
                ->and($copy->participant->relationLoaded('participantable'))->toBeTrue();
        }
    }
});

it('ends an empty window after all older messages disappear', function () {
    PerformanceFixtures::messages($this->peer, 12);
    $chat = Livewire::test(Chat::class, ['conversation' => $this->group->id]);
    $this->group->messages()->whereKey([1, 2])->delete();
    $chat->call('loadOlder')->assertSet('canLoadOlder', false)->assertSet('canLoadMore', false);
    $this->group->messages()->delete();
    $chat->call('loadLatestWindow')->assertSet('olderId', null)->assertSet('newerId', null)
        ->assertSet('canLoadNewer', false)->assertSet('canLoadOlder', false);
});

it('resolves accounts in one batch per morph type across messages, replies and reactions', function () {
    testPanelProvider()->messageReactions();
    $admin = Admin::factory()->create(['id' => $this->viewer->id]);
    $member = $this->group->addParticipant($admin);
    PerformanceFixtures::messages($this->peer, 10);
    $this->group->messages()->whereKey(3)->update(['reply_id' => 1]);
    foreach ($this->group->messages()->get() as $message) {
        $message->reactions()->create(['participant_id' => $this->peer->id, 'emoji' => '👍']);
        $message->reactions()->create(['participant_id' => $member->id, 'emoji' => '👍']);
    }
    $messages = $this->group->messages()->get();
    $probe = app(QueryProbe::class);
    [, $stats] = $probe->measure(fn () => MessageHistory::loadMissing($messages, MessageHistory::relations(true)), profile: true);
    expect($stats['hydration'][User::class]['count'])->toBe(1)
        ->and($stats['hydration'][Admin::class]['count'])->toBe(1);
    [, $view] = $probe->measure(function () use ($messages, $admin) {
        foreach ($messages as $message) {
            expect($message->reactions)->toHaveCount(2);
            foreach ($message->reactions as $reaction) {
                $actor = $reaction->participant->participantable;
                expect($actor->is($admin) || $actor->is($message->sendable))->toBeTrue();
            }
        }
        expect($messages->find(3)->parent->sendable->is($messages->find(1)->sendable))->toBeTrue();
    });
    expect($view['queries'])->toBe(0);
});

it('does not resolve the sender again for each attachment in one send', function () {
    Storage::fake(Wirechat::storage()->disk());
    testPanelProvider()->fileAttachments()->maxUploads(5);
    $files = array_map(fn ($i) => UploadedFile::fake()->create("file$i.pdf", 1, 'application/pdf'), range(1, 5));
    $chat = Livewire::test(Chat::class, ['conversation' => $this->group->id])->set('files', $files)->set('body', 'caption');
    $reads = 0;
    DB::listen(function ($query) use (&$reads) {
        if (str_starts_with($query->sql, 'select * from "users"')) {
            $reads++;
        }
    });
    $chat->call('sendMessage')->assertHasNoErrors()->assertSee('caption');
    expect($chat->get('loadedMessages')->collapse()->pluck('id')->all())->toBe(range(1, 6))
        ->and($reads)->toBe(2); // Sender of queued deliveries, then the freshly reloaded window.
    Queue::assertPushed(NotifyParticipants::class, 6);
});
