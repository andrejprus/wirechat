<?php

use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\AddMembers;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Members;
use Wirechat\Wirechat\Tests\Support\LivewireProbe;
use Wirechat\Wirechat\Tests\Support\PerformanceFixtures as Fixtures;
use Wirechat\Wirechat\Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Fixtures::guard();
    Queue::fake();
    Storage::fake(Wirechat::storage()->disk());
    testPanelProvider()->attachments()->messageReactions()->maxGroupMembers(1000);
    $this->travelTo('2026-06-30 12:00:00');
    fake()->seed(108);
    $this->actingAs(User::factory()->create());
});

/** Store metrics only. Use the same length, sort order and synthetic text across runs. */
function renderingSample(string $axis, int $size, string $action, Closure $request, int $run = 1): Testable
{
    [$result, $metrics] = app(LivewireProbe::class)->measure($request);
    $result->assertStatus(200)->assertHasNoErrors();
    if ($out = getenv('WIRECHAT_RENDERING_OUT')) {
        $row = compact('axis', 'size', 'action', 'run') + $metrics;
        file_put_contents($out, json_encode($row, JSON_THROW_ON_ERROR)."\n", FILE_APPEND | LOCK_EX);
    }

    return $result;
}

it('separates the visible window from stored history, dates, reactions and attachments', function (string $axis, int $size) {
    $actor = auth()->user();
    $group = $actor->createGroup('History');
    Fixtures::members($group, 12);
    $author = $group->participants()->withoutParticipantable($actor)->firstOrFail();
    $group->participant($actor)->update(['conversation_read_at' => now(), 'last_active_at' => now()]);
    $count = match ($axis) {
        'history' => $size, 'window' => 10000, 'days' => 40, default => 10,
    };
    $depth = match ($axis) {
        'window' => $size, 'days' => 40, default => 10,
    };
    Fixtures::messages($author, $count, days: $axis === 'days' ? $size : 1);
    $group->touch();
    $last = $group->messages()->latest('id')->value('id');
    if ($axis === 'attachments') {
        foreach ($group->messages()->oldest('id')->limit($size)->get() as $message) {
            $message->update(['type' => 'attachment', 'body' => null]);
            $message->attachment()->create([
                'file_name' => 'sample.txt', 'original_name' => 'sample.txt', 'mime_type' => 'text/plain',
                'file_path' => 'attachments/sample.txt', 'url' => '/storage/attachments/sample.txt',
            ]);
        }
    }
    if ($axis === 'reactions') {
        $actors = $group->participants()->withoutParticipantable($actor)->limit($size)->pluck('id');
        foreach ($group->messages()->get() as $message) {
            foreach ($actors as $id) {
                $message->reactions()->create(['participant_id' => $id, 'emoji' => '👍']);
            }
        }
    }

    $chat = renderingSample($axis, $size, 'mount', fn () => Livewire::test(Chat::class, ['conversation' => $group->id, 'chunk' => $depth]));
    expect($chat->get('loadedMessages')->collapse())->toHaveCount($depth);
    if ($axis === 'days') {
        expect($chat->get('loadedMessages'))->toHaveCount($size);
    }
    $id = encrypt($last);
    $emoji = testPanelProvider()->getReactionEmojis()[0];
    $runs = getenv('WIRECHAT_RENDERING_OUT') && $axis === 'window' && in_array($size, [10, 40], true) ? 5 : 1;
    for ($run = 1; $run <= $runs; $run++) {
        renderingSample($axis, $size, 'refresh', fn () => $chat->call('$refresh'), $run);
        renderingSample($axis, $size, 'reply', fn () => $chat->call('setReply', $id), $run);
        expect($chat->get('replyMessage')->getKey())->toBe($last);
        renderingSample($axis, $size, 'cancel', fn () => $chat->call('removeReply'), $run)->assertSet('replyMessage', null);
        renderingSample($axis, $size, 'jump loaded', fn () => $chat->call('jumpToMessage', $last), $run)->assertDispatched('scroll-to-message');
    }
    renderingSample($axis, $size, 'reaction', fn () => $chat->call('reactToMessage', $id, $emoji));
})->with(function () {
    // The full synthetic distribution is opt-in. The ordinary suite retains the same assertions.
    $sizes = getenv('WIRECHAT_RENDERING_OUT') ? [
        'window' => [10, 20, 40, 100, 200, 500],
        'history' => [50, 500, 5000, 10000],
        'days' => [1, 10, 40],
        'reactions' => [0, 1, 10],
        'attachments' => [0, 1, 10],
    ] : ['window' => [10], 'days' => [10]];
    foreach ($sizes as $axis => $values) {
        foreach ($values as $size) {
            yield "$axis $size" => [$axis, $size];
        }
    }
});

it('separates group size, member search and selected members', function () {
    $actor = auth()->user();
    $group = $actor->createGroup('Members');
    foreach (getenv('WIRECHAT_RENDERING_OUT') ? [5, 50, 200, 500] : [5] as $n) {
        Fixtures::members($group, $n);
        $members = renderingSample('members', $n, 'mount', fn () => Livewire::test(Members::class, ['conversation' => $group]));
        renderingSample('members', $n, 'more', fn () => $members->call('loadMore'));
        renderingSample('members', $n, 'search', fn () => $members->set('search', 'Member 2'));
    }
    $peers = User::factory()->count(10)->create(['name' => 'Candidate']);
    foreach ($peers as $peer) {
        $actor->createConversationWith($peer);
    }
    $form = Livewire::test(AddMembers::class, ['conversation' => $group])->set('search', 'Candidate');
    foreach ($peers as $index => $peer) {
        $toggle = fn () => $form->call('toggleMember', $peer->getKey(), $peer->getMorphClass());
        if (in_array($index, [0, 4, 9], true)) {
            renderingSample('selected', $index + 1, 'toggle', $toggle)->assertCount('selectedMembers', $index + 1);
        } else {
            $toggle()->assertHasNoErrors();
        }
    }
});
