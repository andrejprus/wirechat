<?php

/**
 * Query and model counts that must not grow with the amount of data.
 */

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Wirechat\Wirechat\Enums\MessageType;
use Wirechat\Wirechat\Enums\ParticipantRole;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Group\Join\Lobby;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\Send;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\AddMembers;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Banned;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Members;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\PastMembers;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Livewire\New\Group as NewGroup;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Services\WirechatSettingsManager;
use Wirechat\Wirechat\Settings\UserSettings;

beforeEach(function () {
    // The dialogs answer 403 while the panel has their action off.
    testPanelProvider()->createChatAction()->createGroupAction();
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

it('refreshes the same message window without extra queries for additional days', function () {
    $counts = [];

    foreach ([1, 5] as $days) {
        $conversation = chatOverDays($this->owner, $days);
        test()->actingAs($this->owner);
        $chat = Livewire::test(Chat::class, ['conversation' => $conversation->id]);
        $ids = $conversation->messages()->orderBy('created_at')->orderBy('id')->pluck('id')->all();
        $counts[$days] = costOf($this->owner, fn () => $chat->call('$refresh')->assertOk())['queries'];
        $chat->assertCount('loadedMessages', $days);
        expect($ids)->toHaveCount(10)
            ->and($chat->get('loadedMessages')->collapse()->pluck('id')->all())->toBe($ids);
    }

    // Both the scoped window and its related records are loaded across all days.
    expect($counts[5])->toBe($counts[1]);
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

    $chat->call('download', encrypt($foreign->id))->assertNotFound();
});

/** The HTML the last update sent, null when the component did not render. */
function renderedHtmlOf(Testable $component): ?string
{
    return (fn () => $this->lastState->getEffects()['html'] ?? null)->call($component);
}

it('loads each further page of members with the same queries', function () {
    testPanelProvider()->maxGroupMembers(100);
    $conversation = groupWith($this->owner, 55);
    test()->actingAs($this->owner);
    $dialog = Livewire::test(Members::class, ['conversation' => $conversation]);
    $counts = [];

    foreach (range(1, 5) as $click) {
        $counts[] = costOf($this->owner, fn () => $dialog->call('loadMore'))['queries'];
    }

    expect(array_unique($counts))->toHaveCount(1);
    $dialog->assertCount('participants', 56)->assertSet('canLoadMore', false);
});

it('skips no member when loading more after others left or changed role', function () {
    $conversation = groupWith($this->owner, 24);
    test()->actingAs($this->owner);
    $dialog = Livewire::test(Members::class, ['conversation' => $conversation]);
    $loaded = $dialog->get('participants');

    // Both would shift the offsets of a second page.
    $dialog->call('removeFromGroup', $loaded[1]->getKey())
        ->call('removeFromGroup', $loaded[2]->getKey());
    $conversation->participants()->whereKeyNot($loaded->modelKeys())->first()
        ->update(['role' => ParticipantRole::ADMIN]);

    $dialog->call('loadMore')->call('loadMore');

    expect($dialog->get('participants')->modelKeys())
        ->toEqualCanonicalizing($conversation->participants()->get()->modelKeys());
});

/**
 * People a search for "Found" returns: outsiders, members, people who left,
 * were removed or were banned, and one who may not be added to groups.
 */
function searchableGroup(User $owner, int $ofEach): Conversation
{
    $conversation = $owner->createGroup('Searched');
    $make = fn (string $kind) => User::factory($ofEach)->sequence(
        fn ($sequence) => ['name' => "Found {$kind} {$sequence->index}"]
    )->create();

    $make('outsider');
    $make('member')->each(fn (User $user) => $conversation->addParticipant($user));
    $make('leaver')->each(function (User $user) use ($conversation): void {
        $conversation->addParticipant($user);
        $user->exitConversation($conversation->fresh());
    });
    $make('removed')->each(fn (User $user) => $conversation->addParticipant($user)->removeByAdmin($owner));
    $make('banned')->each(fn (User $user) => $conversation->addParticipant($user)->banByAdmin($owner));
    $private = User::factory()->create(['name' => 'Found private']);
    Wirechat::settingsManager()->updateFor($private, ['groups_can_add_me' => false]);

    return $conversation->fresh();
}

/** @return array{queries: int, users: Collection} */
function searchCost(User $owner, string $component, array $arguments): array
{
    test()->actingAs($owner);
    $dialog = Livewire::test($component, $arguments);
    $queries = costOf($owner, fn () => $dialog->set('search', 'Found'))['queries'];

    return ['queries' => $queries, 'users' => collect($dialog->get('users'))];
}

/** @return array<int, string> */
function names(Collection $users, ?Closure $filter = null): array
{
    return ($filter ? $users->filter($filter) : $users)->pluck('wirechat_name')->sort()->values()->all();
}

it('searches people to add with the same queries for any number of results', function () {
    $small = searchCost($this->owner, AddMembers::class, ['conversation' => searchableGroup($this->owner, 1)]);
    User::query()->whereKeyNot($this->owner->getKey())->update(['name' => 'Earlier']);
    $large = searchCost($this->owner, AddMembers::class, ['conversation' => searchableGroup($this->owner, 4)]);

    expect($large['queries'])->toBe($small['queries'])
        ->and($large['users'])->toHaveCount(20)
        ->and(names($large['users']))->not->toContain('Found private')
        ->and(names($large['users'], fn (array $user) => $user['belongsToConversation']))
        ->toBe(names($large['users'], fn (array $user) => str($user['wirechat_name'])->contains(' member ')))
        ->and(names($large['users'], fn (array $user) => $user['isBanned']))
        ->toBe(names($large['users'], fn (array $user) => str($user['wirechat_name'])->contains(' banned ')));
});

it('searches people to invite with the same queries for any number of results', function () {
    $arguments = function (int $ofEach): array {
        $conversation = searchableGroup($this->owner, $ofEach);
        $invite = $conversation->group->inviteLinks()->create([
            'panel_id' => testPanelProvider()->getId(),
            'token' => str()->random(22),
            'created_by_id' => $this->owner->getKey(),
            'created_by_type' => $this->owner->getMorphClass(),
            'is_primary' => true,
        ]);

        return ['conversation' => $conversation, 'invite' => $invite];
    };

    $small = searchCost($this->owner, Send::class, $arguments(1));
    User::query()->whereKeyNot($this->owner->getKey())->update(['name' => 'Earlier']);
    $large = searchCost($this->owner, Send::class, $arguments(4));

    expect($large['queries'])->toBe($small['queries'])
        // Outsiders, members and the private user.
        ->and($large['users'])->toHaveCount(9)
        ->and(names($large['users'], fn (array $user) => str($user['wirechat_name'])->contains(['leaver', 'removed', 'banned'])))
        ->toBe([]);
});

it('searches people for a new group with the same queries for any number of results', function () {
    searchableGroup($this->owner, 1);
    $small = searchCost($this->owner, NewGroup::class, []);
    User::query()->whereKeyNot($this->owner->getKey())->update(['name' => 'Earlier']);
    searchableGroup($this->owner, 4);
    $large = searchCost($this->owner, NewGroup::class, []);

    expect($large['queries'])->toBe($small['queries'])
        ->and($large['users'])->toHaveCount(20);
});

it('refreshes the banned list with the same queries for any number of members', function () {
    $counts = [];

    foreach ([2, 9] as $size) {
        $conversation = $this->owner->createGroup('Banned');
        User::factory($size)->create()->each(
            fn (User $user) => $conversation->addParticipant($user)->banByAdmin($this->owner)
        );

        test()->actingAs($this->owner);
        $dialog = Livewire::test(Banned::class, ['conversation' => $conversation->fresh()]);
        $counts[] = costOf($this->owner, fn () => $dialog->call('$refresh'))['queries'];
    }

    expect($counts[1])->toBe($counts[0]);
});

it('asks a replaced settings manager about each search result', function () {
    app()->instance(WirechatSettingsManager::class, new class extends WirechatSettingsManager
    {
        public function for(Model $owner): UserSettings
        {
            return new UserSettings(groups_can_add_me: $owner->name !== 'Found outsider 0');
        }
    });

    $search = searchCost($this->owner, NewGroup::class, []);
    expect($search['users'])->toHaveCount(0);

    searchableGroup($this->owner, 2);
    $search = searchCost($this->owner, NewGroup::class, []);

    expect(names($search['users']))->toContain('Found outsider 1')->not->toContain('Found outsider 0');
});

it('searches a result set larger than the database can take as one condition per result', function (string $component, bool $messageRequests) {
    // SQLite refuses an expression of more than 1000 levels.
    testPanelProvider()->messageRequests($messageRequests);
    $conversation = $this->owner->createGroup('Large');
    User::query()->insert(collect(range(1, 1100))->map(fn (int $i): array => [
        'name' => "Found {$i}", 'email' => "found{$i}@example.test", 'password' => 'secret',
    ])->all());
    $arguments = match ($component) {
        AddMembers::class => ['conversation' => $conversation],
        Send::class => ['conversation' => $conversation, 'invite' => $conversation->group->inviteLinks()->create([
            'panel_id' => testPanelProvider()->getId(),
            'token' => str()->random(22),
            'created_by_id' => $this->owner->getKey(),
            'created_by_type' => $this->owner->getMorphClass(),
            'is_primary' => true,
        ])],
        default => [],
    };

    $search = searchCost($this->owner, $component, $arguments);

    expect($search['users'])->toHaveCount(1100);
})->with([AddMembers::class, Send::class, NewGroup::class])
    ->with(['open panel' => false, 'message requests' => true]);
