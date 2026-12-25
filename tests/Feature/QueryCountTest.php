<?php

/**
 * Query and model counts that must not grow with the amount of data.
 */

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Wirechat\Wirechat\Enums\MessageType;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Group\Join\Lobby;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Members;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\PastMembers;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Models\Conversation;

beforeEach(function () {
    Storage::fake(Wirechat::storage()->disk());
    testPanelProvider()->attachments()->groupInvitations()->registerRoutes(true);
    $this->owner = User::factory()->create();
});

afterEach(fn () => Carbon::setTestNow());

/** @return array{queries: int, participants: int} */
function costOf(User $user, Closure $request): array
{
    // A request loads its user once.
    test()->actingAs(User::query()->findOrFail($user->getKey()));

    $cost = ['queries' => 0, 'participants' => 0];
    $counting = true;
    DB::listen(function () use (&$cost, &$counting): void {
        $cost['queries'] += $counting ? 1 : 0;
    });
    app('events')->listen('eloquent.retrieved: '.Wirechat::participantModelClass(), function () use (&$cost, &$counting): void {
        $cost['participants'] += $counting ? 1 : 0;
    });

    $request();
    $counting = false;

    return $cost;
}

function groupWith(User $owner, int $members, int $pastMembers = 0): Conversation
{
    $conversation = $owner->createGroup('Counted');

    foreach (User::factory($members)->create() as $member) {
        $conversation->addParticipant($member);
    }

    foreach (User::factory($pastMembers)->create() as $member) {
        $conversation->addParticipant($member)->removeByAdmin($owner);
    }

    return $conversation->fresh();
}

/** Ten messages from the owner, spread over the given number of days; every one after the first replies to an attachment. */
function chatOverDays(User $owner, int $days): Conversation
{
    $conversation = groupWith($owner, 2);
    $sender = $conversation->participant($owner)->getKey();
    $parent = null;

    foreach (range(0, 9) as $n) {
        Carbon::setTestNow(Carbon::parse('2026-03-01 10:00:00')->addDays($n % $days)->addMinutes($n));
        $message = Wirechat::messageModelClass()::create([
            'conversation_id' => $conversation->id,
            'participant_id' => $sender,
            'reply_id' => $parent?->id,
            'body' => $parent ? "Reply {$n}" : null,
            'type' => $parent ? MessageType::TEXT : MessageType::ATTACHMENT,
        ]);
        $parent ??= tap($message, fn ($first) => $first->attachment()->create([
            'file_path' => 'attachments/a.txt', 'file_name' => 'a.txt', 'original_name' => 'a.txt',
            'mime_type' => 'text/plain', 'url' => '/storage/attachments/a.txt',
        ]));
    }

    Carbon::setTestNow();

    return $conversation->fresh();
}

it('restores a member list with the same queries for any number of members', function (string $component, int $pastMembers) {
    $counts = [];

    foreach ([2, 9] as $size) {
        $conversation = groupWith($this->owner, $size, $pastMembers ? $size : 0);
        test()->actingAs($this->owner);
        $dialog = Livewire::test($component, ['conversation' => $conversation]);
        $counts[] = costOf($this->owner, fn () => $dialog->call('$refresh'))['queries'];
    }

    expect($counts[1])->toBe($counts[0]);
})->with([
    'members' => [Members::class, 0],
    'past members' => [PastMembers::class, 1],
]);

it('keeps member actions working on the restored list', function () {
    $conversation = groupWith($this->owner, 12);
    $removed = $conversation->participants()->latest('id')->first();

    test()->actingAs($this->owner);
    Livewire::test(Members::class, ['conversation' => $conversation])
        ->call('loadMore')
        ->assertCount('participants', 13)
        ->call('removeFromGroup', $removed->getKey())
        ->assertCount('participants', 12)
        ->set('search', 'no such name')
        ->assertCount('participants', 0);
});

it('adds only one query for each further day of loaded messages', function () {
    $counts = [];

    foreach ([1, 5] as $days) {
        $conversation = chatOverDays($this->owner, $days);
        test()->actingAs($this->owner);
        $chat = Livewire::test(Chat::class, ['conversation' => $conversation->id]);
        $counts[$days] = costOf($this->owner, fn () => $chat->call('$refresh'))['queries'];
    }

    // Livewire restores each day group itself; the relations are loaded once.
    expect($counts[5] - $counts[1])->toBe(4);
});

it('does not load the members of listed groups', function () {
    groupWith($this->owner, 8)->touch();
    Wirechat::messageModelClass()::create([
        'conversation_id' => Wirechat::conversationModelClass()::query()->value('id'),
        'participant_id' => Wirechat::participantModelClass()::query()->value('id'),
        'body' => 'Hello',
        'type' => MessageType::TEXT,
    ]);

    test()->actingAs($this->owner);
    $cost = costOf($this->owner, fn () => Livewire::test(Chats::class)->assertSee('Counted'));

    // Only the sender of the last message.
    expect($cost['participants'])->toBe(1);
});

it('loads only the previewed members of an invited group', function (Closure $open) {
    $conversation = groupWith($this->owner, 15);
    $invite = $conversation->group->inviteLinks()->create([
        'panel_id' => testPanelProvider()->getId(),
        'token' => str_repeat('q', 22),
        'created_by_id' => $this->owner->getKey(),
        'created_by_type' => $this->owner->getMorphClass(),
        'is_primary' => true,
    ]);
    $outsider = User::factory()->create();

    test()->actingAs($outsider);
    $cost = costOf($outsider, fn () => $open($invite));

    expect($cost['participants'])->toBeLessThanOrEqual(6);
})->with([
    'dialog' => [fn () => fn ($invite) => Livewire::test(Lobby::class, ['token' => $invite->token, 'panel' => testPanelProvider()->getId()])
        ->assertSee('16 members')
        ->call('$refresh')
        ->assertSee('16 members')],
    'page' => [fn () => fn ($invite) => test()->get(testPanelProvider()->inviteRouteIfRegistered($invite->token))
        ->assertOk()
        ->assertViewHas('membersPreview', fn ($members) => $members->count() === 5)],
]);

it('downloads without rendering the chat again and still refuses', function () {
    $conversation = chatOverDays($this->owner, 1);
    $attachment = Wirechat::attachmentModelClass()::query()->firstOrFail();
    Storage::disk(Wirechat::storage()->disk())->put('attachments/a.txt', 'hello');

    test()->actingAs($this->owner);
    $chat = Livewire::test(Chat::class, ['conversation' => $conversation->id]);

    $chat->call('download', encrypt($attachment->id))->assertFileDownloaded('a.txt');
    expect(renderedHtmlOf($chat))->toBeNull();

    $stranger = User::factory()->create();
    chatOverDays($stranger, 1);
    $foreign = Wirechat::attachmentModelClass()::query()->latest('id')->firstOrFail();

    $chat->call('download', encrypt($foreign->id))->assertForbidden();
});

/** The HTML the last update sent, null when the component did not render. */
function renderedHtmlOf(Testable $component): ?string
{
    return (fn () => $this->lastState->getEffects()['html'] ?? null)->call($component);
}
