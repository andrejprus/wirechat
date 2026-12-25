<?php

use App\Models\User;
use Illuminate\Broadcasting\Broadcasters\LogBroadcaster;
use Illuminate\Broadcasting\BroadcastEvent;
use Illuminate\Contracts\Broadcasting\Factory as BroadcastingFactory;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Wirechat\Wirechat\Events\ConversationStateChanged;
use Wirechat\Wirechat\Events\ParticipantStateChanged;
use Wirechat\Wirechat\Helpers\MorphClassResolver;
use Wirechat\Wirechat\Support\LiveUpdates;

beforeEach(function () {
    $this->realEvents = app('events');
    // Send at once: there is no response to wait for here.
    $this->withoutDefer();
    $this->owner = User::factory()->create();
    $this->member = User::factory()->create();
    $this->group = $this->owner->createGroup('My Group', 'About');
    app()->forgetInstance(LiveUpdates::class);
    Event::fake([ConversationStateChanged::class, ParticipantStateChanged::class]);
});

$channelOf = fn (User $user) => MorphClassResolver::encode($user->getMorphClass()).'.'.$user->getKey();

test('a new member is announced to the conversation and to that member', function () use ($channelOf) {
    $this->group->addParticipant($this->member);

    Event::assertDispatched(ConversationStateChanged::class, fn ($event) => $event->changed === ['members']
        && $event->broadcastOn()[0]->name === "private-test.conversation.{$this->group->id}"
        && $event->broadcastWith() === ['conversation_id' => $this->group->id, 'changed' => ['members']]);
    Event::assertDispatched(ParticipantStateChanged::class, fn ($event) => $event->participants === [$channelOf($this->member)]
        && $event->broadcastOn()[0]->name === 'private-test.participant.'.$channelOf($this->member)
        && $event->broadcastWith() === ['conversation_id' => $this->group->id, 'changed' => ['membership']]);
});

test('what others see of a group or a member is announced', function (string $scope, Closure $change) {
    $participant = $this->group->addParticipant($this->member);
    app()->forgetInstance(LiveUpdates::class);
    Event::fake([ConversationStateChanged::class]);

    $change($this->group, $participant, $this->owner, $this->member);

    Event::assertDispatched(ConversationStateChanged::class, fn ($event) => in_array($scope, $event->changed, true));
})->with([
    'name' => ['info', fn ($group) => $group->group->update(['name' => 'Other'])],
    'description' => ['info', fn ($group) => $group->group->update(['description' => 'Other'])],
    'photo' => ['info', fn ($group) => $group->group->cover()->create(['file_path' => 'a.png', 'file_name' => 'a.png', 'original_name' => 'a.png', 'mime_type' => 'image/png', 'url' => '/a.png'])],
    'permissions' => ['permissions', fn ($group) => $group->group->forceFill(['allow_members_to_send_messages' => false])->save()],
    'role' => ['members', fn ($group, $participant) => $participant->update(['role' => 'admin'])],
    'exit' => ['members', fn ($group, $participant) => $participant->exitConversation()],
    'removal' => ['members', fn ($group, $participant, $owner) => $participant->removeByAdmin($owner)],
    'ban' => ['members', fn ($group, $participant, $owner) => $participant->banByAdmin($owner)],
    'lifted ban' => ['members', function ($group, $participant, $owner) {
        $participant->banByAdmin($owner);
        Event::fake([ConversationStateChanged::class]);
        $participant->liftBanByAdmin();
    }],
    'join request' => ['join-requests', fn ($group) => $group->group->requestToJoin(User::factory()->create())],
    'invite link' => ['invites', fn ($group, $participant, $owner) => $group->group->inviteLinks()->create(['panel_id' => 'test', 'token' => str_repeat('a', 22)])],
]);

test('reading, opening and using a link announce nothing', function () {
    $participant = $this->group->addParticipant($this->member);
    $invite = $this->group->group->inviteLinks()->create(['panel_id' => 'test', 'token' => str_repeat('b', 22)]);
    app()->forgetInstance(LiveUpdates::class);
    Event::fake([ConversationStateChanged::class, ParticipantStateChanged::class]);

    $this->group->markAsRead($this->member);
    $participant->update(['last_active_at' => now(), 'conversation_deleted_at' => now(), 'conversation_cleared_at' => now()]);
    $this->owner->sendMessageTo($this->group, 'Hello');
    $invite->markUsed();

    Event::assertNothingDispatched();
});

test('a new group tells its members, not itself, and a new private chat tells nobody', function () use ($channelOf) {
    $this->owner->createConversationWith($this->member);
    Event::assertNothingDispatched();
    app()->forgetInstance(LiveUpdates::class);

    DB::transaction(function () {
        $group = $this->owner->createGroup('Second');
        $group->addParticipant($this->member);
    });

    Event::assertNotDispatched(ConversationStateChanged::class);
    Event::assertDispatched(ParticipantStateChanged::class, fn ($event) => $event->participants === [$channelOf($this->member)]);
});

test('nothing is announced for a change that is rolled back', function () {
    try {
        DB::transaction(function () {
            $this->group->addParticipant($this->member);

            throw new RuntimeException('no');
        });
    } catch (RuntimeException) {
    }

    Event::assertNothingDispatched();
});

test('nothing is announced without broadcasting or live updates', function (Closure $configure) {
    $configure(testPanelProvider());

    $this->group->addParticipant($this->member);

    Event::assertNothingDispatched();
})->with([
    'no broadcasting' => [fn ($panel) => $panel->broadcasting(false)],
    'no live updates' => [fn ($panel) => $panel->liveUpdates(false)],
]);

test('everybody who got the same change shares one event of at most 100 channels', function () {
    $this->withDefer();
    testPanelProvider()->maxGroupMembers(500);
    $members = User::factory()->count(150)->create();

    foreach ($members as $member) {
        $this->group->addParticipant($member);
    }

    Event::assertNothingDispatched();
    app(DeferredCallbackCollection::class)->invoke();

    Event::assertDispatchedTimes(ConversationStateChanged::class, 1);
    Event::assertDispatchedTimes(ParticipantStateChanged::class, 2);
});

test('a queue worker sends the event on the panel of the change, without the sending tab', function () {
    $broadcaster = new class(app('log')) extends LogBroadcaster
    {
        public array $sent = [];

        public function broadcast(array $channels, $event, array $payload = []): void
        {
            $this->sent[] = [array_map(strval(...), $channels), $event, $payload];
        }
    };
    // The real dispatcher, so that the broadcast is queued.
    Event::swap($this->realEvents);
    app()->forgetInstance(BroadcastingFactory::class);
    config()->set('broadcasting.default', 'scripted');
    config()->set('broadcasting.connections.scripted', ['driver' => 'scripted']);
    Broadcast::extend('scripted', fn () => $broadcaster);
    Queue::fake();
    request()->headers->set('X-Socket-ID', '12.34');
    testPanelProvider()->eventsQueue('wc-events');

    $this->group->addParticipant($this->member);

    // What a worker receives is the serialized job.
    $jobs = Queue::pushed(BroadcastEvent::class, fn ($job) => $job->event instanceof ConversationStateChanged);
    expect($jobs)->toHaveCount(1)
        ->and(Queue::pushedJobs()[BroadcastEvent::class][0]['queue'])->toBe('wc-events');

    unserialize(serialize($jobs->first()))->handle(app(BroadcastingFactory::class));

    [$channels, $name, $payload] = $broadcaster->sent[0];
    expect($channels)->toBe(["private-test.conversation.{$this->group->id}"])
        ->and($name)->toBe(ConversationStateChanged::class)
        ->and($payload)->toBe(['conversation_id' => $this->group->id, 'changed' => ['members'], 'socket' => '12.34']);
});

test('a new name or photo reaches the chat list of everybody still in the group', function (Closure $change) use ($channelOf) {
    $this->group->addParticipant($this->member);
    [$left, $removed, $banned] = User::factory()->count(3)->create()
        ->map(fn (User $user) => $this->group->addParticipant($user))->all();
    $left->exitConversation();
    $removed->removeByAdmin($this->owner);
    $banned->banByAdmin($this->owner);
    app()->forgetInstance(LiveUpdates::class);
    Event::fake([ParticipantStateChanged::class]);

    $change($this->group->fresh());

    Event::assertDispatchedTimes(ParticipantStateChanged::class, 1);
    Event::assertDispatched(ParticipantStateChanged::class, function ($event) use ($channelOf) {
        return collect($event->participants)->sort()->values()->all() === collect([$channelOf($this->owner), $channelOf($this->member)])->sort()->values()->all()
            && $event->broadcastWith() === ['conversation_id' => $this->group->id, 'changed' => ['details']];
    });
})->with([
    'name' => [fn ($group) => $group->group->update(['name' => 'Other'])],
    'photo' => [fn ($group) => $group->group->cover()->create(['file_path' => 'a.png', 'file_name' => 'a.png', 'original_name' => 'a.png', 'mime_type' => 'image/png', 'url' => '/a.png'])],
]);

test('what the chat list does not show is not sent to the members', function () {
    $this->group->group->update(['description' => 'Other']);

    Event::assertNotDispatched(ParticipantStateChanged::class);
});
