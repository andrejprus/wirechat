<?php

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Members;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Tests\Support\PerformanceFixtures;

class StrictHistoryMessage extends Message {}

function withStrictModels(Closure $operation): void
{
    $lazy = Model::preventsLazyLoading();
    $missing = Model::preventsAccessingMissingAttributes();
    $discard = Model::preventsSilentlyDiscardingAttributes();
    try {
        Model::shouldBeStrict();
        expect(Model::preventsLazyLoading() && Model::preventsAccessingMissingAttributes()
            && Model::preventsSilentlyDiscardingAttributes())->toBeTrue();
        $operation();
    } finally {
        Model::preventLazyLoading($lazy);
        Model::preventAccessingMissingAttributes($missing);
        Model::preventSilentlyDiscardingAttributes($discard);
    }
}

it('loads the list, history and members with strict checks on initial and restored models', function (bool $enabled, string $mode, bool $override) {
    Queue::fake();
    if ($override) {
        config(['wirechat.models.message' => StrictHistoryMessage::class]);
    }
    testPanelProvider()->unreadIndicator($enabled, $mode)->messageReactions($enabled);
    [$viewer, $peer] = User::factory(2)->create()->all();
    $group = $viewer->createGroup('Strict group');
    PerformanceFixtures::messages($group->addParticipant($peer), 16);
    $private = $viewer->createConversationWith($peer);
    PerformanceFixtures::messages($private->participant($peer), 1);
    $this->actingAs($viewer);

    withStrictModels(function () use ($group, $private, $override) {
        $incomplete = $group->fresh(['participants:id,conversation_id']);
        expect($incomplete->getUnreadCountFor(auth()->user()))->toBe(16)
            ->and($incomplete->unreadMessages(auth()->user()))->toHaveCount(16);
        $single = Conversation::query()->with('messages.participant.participantable')->findOrFail($private->id);
        expect($single->messages->sole()->sendable)->toBeInstanceOf(User::class);
        $messages = $group->messages()->with('participant.participantable')->get();
        expect($messages)->toHaveCount(16)
            ->and($messages->first()->preventsLazyLoading)->toBeTrue()
            ->and($messages->first()::class)->toBe($override ? StrictHistoryMessage::class : Message::class);
        Livewire::test(Chats::class)->assertSee('Strict group')->call('$refresh')->assertSee('Sample 0');
        Livewire::test(Chat::class, ['conversation' => $group->id])->assertSee('Sample 15')
            ->call('$refresh')->assertSee('Sample 15')->call('loadOlder')->assertSee('Sample 0');
        Livewire::test(Chat::class, ['conversation' => $private->id])->assertSee('Sample 0')
            ->call('$refresh')->assertSee('Sample 0');
        Livewire::test(Members::class, ['conversation' => $group])->call('$refresh')->assertCount('participants', 2);
    });
})->with([[true, 'dot', false], [true, 'count', true], [false, 'count', false]]);
