<?php

/**
 * Which messages each viewer sees. Every check also compares the scope of the
 * package with a copy of its rules (tests/Support/ReferenceMessageVisibility.php),
 * through the plain model, the relation and the relations built on it.
 */

use App\Models\Admin;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Enums\Actions;
use Wirechat\Wirechat\Enums\ConversationType;
use Wirechat\Wirechat\Enums\MessageRequestStatus;
use Wirechat\Wirechat\Enums\ParticipantRole;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Models\Scopes\WithoutRemovedMessages;
use Wirechat\Wirechat\Tests\Support\ReferenceMessageVisibility;

afterEach(function () {
    Relation::morphMap([], false);
    Message::addGlobalScope(WithoutRemovedMessages::class, new WithoutRemovedMessages);
});

function visibilityAt(int $minute): Carbon
{
    return Carbon::parse('2026-03-01 00:00:00')->addMinutes($minute);
}

/** @return array{Conversation, array<string, User>, array<string, Participant>} */
function visibilityGroup(): array
{
    $users = ['a' => User::factory()->create(), 'b' => User::factory()->create(), 'c' => User::factory()->create()];
    $group = $users['a']->createGroup('Visibility');
    $group->addParticipant($users['b']);
    $group->addParticipant($users['c']);

    return [$group, $users, array_map(fn (User $user) => $group->participant($user), $users)];
}

function visibilityMessage(Conversation $conversation, Participant $sender, int $minute): Message
{
    return Wirechat::messageModelClass()::forceCreate([
        'conversation_id' => $conversation->id,
        'participant_id' => $sender->id,
        'body' => "at {$minute}",
        'created_at' => visibilityAt($minute),
        'updated_at' => visibilityAt($minute),
    ]);
}

function visibilityDelete(Message $message, Model $actor, ?string $actorType = null, Actions $type = Actions::DELETE): void
{
    Wirechat::actionModelClass()::create([
        'actionable_id' => $message->id,
        'actionable_type' => $message->getMorphClass(),
        'actor_id' => $actor->getKey(),
        'actor_type' => $actorType ?? $actor->getMorphClass(),
        'type' => $type,
    ]);
}

function visibilityTimes(Participant $participant, ?int $cleared, ?int $deleted): void
{
    DB::table($participant->getTable())->where('id', $participant->id)->update([
        'conversation_cleared_at' => $cleared === null ? null : visibilityAt($cleared),
        'conversation_deleted_at' => $deleted === null ? null : visibilityAt($deleted),
    ]);
}

function visibilityRequest(Conversation $conversation, User $sender, User $recipient, MessageRequestStatus $status): void
{
    Wirechat::messageRequestModelClass()::forceCreate([
        'conversation_id' => $conversation->id,
        'sender_id' => $sender->id,
        'sender_type' => $sender->getMorphClass(),
        'recipient_id' => $recipient->id,
        'recipient_type' => $recipient->getMorphClass(),
        'status' => $status,
    ]);
}

/**
 * What the current viewer gets through every way the package reads messages.
 *
 * @return array<string, mixed>
 */
function visibilitySnapshot(?Model $viewer): array
{
    $conversations = Wirechat::conversationModelClass()::query()->with(['lastMessage', 'messages'])->get();
    $sorted = fn ($ids) => $ids->sort()->values()->all();

    $snapshot = [
        'all' => $sorted(Wirechat::messageModelClass()::query()->pluck((new Message)->getQualifiedKeyName())),
        'relation' => $conversations->mapWithKeys(fn ($c) => [(string) $c->id => $sorted($c->messages->pluck('id'))])->all(),
        'last' => $conversations->mapWithKeys(fn ($c) => [(string) $c->id => $c->lastMessage?->id])->all(),
    ];

    if ($viewer !== null) {
        $snapshot['unread'] = Wirechat::conversationModelClass()::query()->withUnreadCountFor($viewer)->get()
            ->mapWithKeys(fn ($c) => [(string) $c->id => (int) $c->unread_messages_count])->all();
    }

    return $snapshot;
}

/**
 * The ids the viewer sees, after checking them against the reference rules.
 *
 * @return list<int>
 */
function visibleTo(?Model $viewer): array
{
    $viewer === null ? auth()->logout() : test()->actingAs($viewer);

    Message::addGlobalScope(WithoutRemovedMessages::class, new ReferenceMessageVisibility);
    $expected = visibilitySnapshot($viewer);
    Message::addGlobalScope(WithoutRemovedMessages::class, new WithoutRemovedMessages);
    $actual = visibilitySnapshot($viewer);

    expect($actual)->toEqual($expected);

    return $actual['all'];
}

/** @param array<int, Message> $messages */
function idsOf(array $messages): array
{
    return collect($messages)->map->id->sort()->values()->all();
}

it('hides what the viewer deleted for themselves, however the actor was stored', function (bool $morphAlias) {
    if ($morphAlias) {
        Relation::morphMap(['chat-participant' => Participant::class]);
    }

    [$group, $users, $members] = visibilityGroup();
    $m = array_map(fn (int $minute) => visibilityMessage($group, $members['b'], $minute), range(0, 7));

    $other = $users['a']->createGroup('Elsewhere');
    $elsewhere = $other->participant($users['a']);

    visibilityDelete($m[1], $users['a']);                                          // the user model
    visibilityDelete($m[2], $members['a'], Participant::class);                    // participant by class name
    visibilityDelete($m[3], $members['a']);                                        // participant by morph class or alias
    visibilityDelete($m[4], $members['b']);                                        // somebody else
    visibilityDelete($m[5], $elsewhere);                                           // own participant of another conversation
    visibilityDelete($m[6], $users['a'], type: Actions::ARCHIVE);                  // not a delete
    visibilityDelete($m[7], $users['c']);                                          // another user model

    expect((new Participant)->getMorphClass())->toBe($morphAlias ? 'chat-participant' : Participant::class)
        ->and(visibleTo($users['a']))->toBe(idsOf([$m[0], $m[4], $m[5], $m[6], $m[7]]))
        ->and(visibleTo($users['b']))->toBe(idsOf([$m[0], $m[1], $m[2], $m[3], $m[5], $m[6], $m[7]]))
        ->and(visibleTo($users['c']))->toBe(idsOf([$m[0], $m[1], $m[2], $m[3], $m[4], $m[5], $m[6]]));
})->with(['class names' => false, 'morph map' => true]);

it('shows what is newer than the clear or delete date of the viewer', function (?int $cleared, ?int $deleted, array $visible) {
    [$group, $users, $members] = visibilityGroup();
    $m = [];
    foreach (range(1, 5) as $minute) {
        $m[$minute] = visibilityMessage($group, $members['b'], $minute);
    }

    visibilityTimes($members['a'], $cleared, $deleted);

    expect(visibleTo($users['a']))->toBe(idsOf(array_map(fn (int $minute) => $m[$minute], $visible)))
        ->and(visibleTo($users['c']))->toHaveCount(5);
})->with([
    'neither' => [null, null, [1, 2, 3, 4, 5]],
    'cleared, equal date hidden' => [3, null, [4, 5]],
    'deleted, equal date hidden' => [null, 3, [4, 5]],
    // The two dates are OR'ed: newer than either one is enough, so the earlier one decides.
    'cleared before deleted' => [2, 4, [3, 4, 5]],
    'deleted before cleared' => [4, 2, [3, 4, 5]],
    'both the same' => [5, 5, []],
]);

it('shows a pending request thread to its recipient, who is no participant yet', function (MessageRequestStatus $status, bool $recipientSees) {
    [$sender, $recipient, $stranger] = User::factory(3)->create()->all();
    $conversation = Conversation::forceCreate(['type' => ConversationType::PRIVATE]);
    $participant = Participant::create([
        'conversation_id' => $conversation->id,
        'participantable_id' => $sender->id,
        'participantable_type' => $sender->getMorphClass(),
        'role' => ParticipantRole::OWNER,
    ]);
    $first = visibilityMessage($conversation, $participant, 1);
    $deleted = visibilityMessage($conversation, $participant, 2);
    visibilityDelete($deleted, $recipient);
    visibilityRequest($conversation, $sender, $recipient, $status);

    expect(visibleTo($recipient))->toBe($recipientSees ? [$first->id] : [])
        ->and(visibleTo($sender))->toBe(idsOf([$first, $deleted]))
        ->and(visibleTo($stranger))->toBe([]);

    // Being the sender of a request shows nothing that the participant row does not.
    visibilityTimes($participant, 1, null);

    expect(visibleTo($sender))->toBe([$deleted->id])
        ->and(visibleTo($recipient))->toBe($recipientSees ? [$first->id] : []);

    // The request branch does not depend on the sender row of the message.
    DB::table($participant->getTable())->where('id', $participant->id)->update(['exited_at' => now()]);

    expect(visibleTo($recipient))->toBe($recipientSees ? [$first->id] : [])
        ->and(visibleTo($sender))->toBe([]);
})->with([
    'pending' => [MessageRequestStatus::PENDING, true],
    'accepted' => [MessageRequestStatus::ACCEPTED, false],
    'dismissed' => [MessageRequestStatus::DISMISSED, false],
]);

it('filters nothing for a guest', function () {
    [$group, $users, $members] = visibilityGroup();
    $message = visibilityMessage($group, $members['b'], 1);
    visibilityDelete($message, $users['a']);
    visibilityTimes($members['a'], 5, 5);
    DB::table($members['b']->getTable())->where('id', $members['b']->id)->update(['exited_at' => now()]);

    expect(visibleTo(null))->toBe([$message->id])
        ->and(visibleTo($users['a']))->toBe([]);
});

it('keeps apart two user models with the same id', function () {
    [$group, $users, $members] = visibilityGroup();
    $admin = Admin::forceCreate(['id' => $users['a']->id, 'name' => 'Same id', 'email' => 'same@example.test', 'password' => 'x']);
    $message = visibilityMessage($group, $members['b'], 1);

    expect(visibleTo($admin))->toBe([]);

    $group->addParticipant($admin);
    visibilityDelete($message, $admin);

    expect(visibleTo($users['a']))->toBe([$message->id])
        ->and(visibleTo($admin))->toBe([]);
});

it('hides the messages of a sender who is no longer a member', function (string $gone, bool $visible) {
    [$group, $users, $members] = visibilityGroup();
    $message = visibilityMessage($group, $members['b'], 1);
    $row = DB::table($members['b']->getTable())->where('id', $members['b']->id);

    match ($gone) {
        'exited' => $row->update(['exited_at' => now()]),
        'removed by an admin' => $members['b']->removeByAdmin($users['a']),
        // Participant does not use SoftDeletes: the column alone hides nothing.
        'deleted_at set' => $row->update(['deleted_at' => now()]),
        'row gone' => $row->delete(),
    };

    expect(visibleTo($users['a']))->toBe($visible ? [$message->id] : []);
})->with([
    ['exited', false],
    ['removed by an admin', false],
    ['deleted_at set', true],
    ['row gone', false],
]);

it('hides everything from a viewer who is no longer a member', function () {
    [$group, $users, $members] = visibilityGroup();
    $message = visibilityMessage($group, $members['b'], 1);
    $members['a']->newQueryWithoutScopes()->whereKey($members['a']->id)->update(['exited_at' => now()]);

    expect(visibleTo($users['a']))->toBe([])
        ->and(visibleTo($users['c']))->toBe([$message->id]);
});

it('follows the conversation of the sender row, and needs that conversation', function () {
    [$group, $users, $members] = visibilityGroup();
    $other = $users['a']->createGroup('Only mine');
    $mine = $other->participant($users['a']);

    // A message filed under one conversation with the sender row of another one.
    $misfiled = visibilityMessage($group, $mine, 1);

    expect(visibleTo($users['a']))->toBe([$misfiled->id])
        ->and(visibleTo($users['b']))->toBe([]);

    // No foreign keys here: the conversation goes and its rows stay.
    DB::table($other->getTable())->where('id', $other->id)->delete();

    expect(visibleTo($users['a']))->toBe([]);
});

it('hides a message without a sender row', function () {
    Schema::table(Wirechat::messageModelTable(), fn (Blueprint $table) => $table->unsignedBigInteger('participant_id')->nullable()->change());

    [$group, $users, $members] = visibilityGroup();
    $message = visibilityMessage($group, $members['b'], 1);
    DB::table($message->getTable())->where('id', $message->id)->update(['participant_id' => null]);

    expect(visibleTo($users['a']))->toBe([]);
});

/**
 * Random conversations, members, dates, actions and requests; every viewer.
 */
function visibilityRandomData(int $seed): array
{
    mt_srand($seed);
    $users = User::factory(5)->create()->all();
    $conversations = $participants = [];

    foreach (range(1, 6) as $i) {
        $conversation = Conversation::forceCreate(['type' => $i % 2 ? ConversationType::GROUP : ConversationType::PRIVATE]);
        $conversations[] = $conversation;

        foreach ($users as $user) {
            if (mt_rand(0, 2) === 0) {
                continue;
            }

            $participant = Participant::create([
                'conversation_id' => $conversation->id,
                'participantable_id' => $user->id,
                'participantable_type' => $user->getMorphClass(),
                'role' => ParticipantRole::PARTICIPANT,
            ]);
            $participants[$conversation->id][] = $participant;

            visibilityTimes($participant, mt_rand(0, 3) === 0 ? mt_rand(0, 20) : null, mt_rand(0, 3) === 0 ? mt_rand(0, 20) : null);
            DB::table($participant->getTable())->where('id', $participant->id)->update([
                'exited_at' => mt_rand(0, 8) === 0 ? now() : null,
                'conversation_read_at' => mt_rand(0, 1) ? visibilityAt(mt_rand(0, 20)) : null,
            ]);
        }

        foreach (range(1, 2) as $request) {
            visibilityRequest($conversation, $users[mt_rand(0, 4)], $users[mt_rand(0, 4)], MessageRequestStatus::cases()[mt_rand(0, 2)]);
        }
    }

    $all = array_merge(...array_values($participants));

    foreach ($conversations as $conversation) {
        foreach (range(1, 12) as $n) {
            if (empty($participants[$conversation->id])) {
                continue;
            }

            $sender = $participants[$conversation->id][array_rand($participants[$conversation->id])];
            $message = visibilityMessage($conversation, $sender, mt_rand(0, 20));

            foreach (range(0, mt_rand(0, 2)) as $action) {
                $actor = mt_rand(0, 2) === 0 ? $users[mt_rand(0, 4)] : $all[mt_rand(0, count($all) - 1)];
                visibilityDelete($message, $actor, type: mt_rand(0, 4) === 0 ? Actions::ARCHIVE : Actions::DELETE);
            }
        }
    }

    return $users;
}

it('selects the same messages as the reference rules over varied data', function (int $seed) {
    $seen = 0;

    foreach (visibilityRandomData($seed) as $user) {
        $seen += count(visibleTo($user));
    }

    visibleTo(null);

    expect($seen)->toBeGreaterThan(0);
})->with([1, 2, 3, 4]);

/** Recreates the package tables, which read the configuration when they are made. */
function visibilityRebuildSchema(array $config): void
{
    $files = glob(__DIR__.'/../../database/migrations/*.php');

    foreach (array_reverse($files) as $file) {
        (include $file)->down();
    }

    config($config);
    Wirechat::resetTableNameCache();

    foreach ($files as $file) {
        (include $file)->up();
    }
}

it('keeps the rules with UUID conversations and a table prefix', function (array $config) {
    visibilityRebuildSchema($config);

    [$group, $users, $members] = visibilityGroup();
    $m = array_map(fn (int $minute) => visibilityMessage($group, $members['b'], $minute), range(0, 4));
    visibilityDelete($m[3], $members['a']);
    visibilityDelete($m[4], $users['a']);
    visibilityTimes($members['a'], 0, null);

    expect(visibleTo($users['a']))->toBe(idsOf([$m[1], $m[2]]))
        ->and(visibleTo($users['b']))->toHaveCount(5);

    foreach (visibilityRandomData(5) as $user) {
        visibleTo($user);
    }
})->with([
    'uuid' => [['wirechat.uses_uuid_for_conversations' => true]],
    'prefix' => [['wirechat.table_prefix' => 'other_']],
    'both' => [['wirechat.uses_uuid_for_conversations' => true, 'wirechat.table_prefix' => 'other_']],
]);
