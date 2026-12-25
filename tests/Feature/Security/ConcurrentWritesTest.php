<?php

/*
 * Two requests acting on the same rows. SQLite ignores lockForUpdate(), so these
 * tests check that the write lock is taken before anything is read, or let the
 * other request commit at the exact point where it used to do damage.
 */

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Wirechat\Wirechat\Enums\JoinRequestStatus;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Group\Join\Lobby;
use Wirechat\Wirechat\Livewire\Chat\Group\Join\Requests;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\Links;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Invite;

beforeEach(fn () => testPanelProvider()->groupInvitations()->messageRequests());

/** Run $competitor once, right after the first query that $matches. */
function raceAfter(Closure $matches, Closure $competitor): void
{
    $done = false;

    DB::listen(function ($query) use ($matches, $competitor, &$done) {
        if (! $done && $matches($query->sql)) {
            $done = true;
            $competitor();
        }
    });
}

/**
 * Whether $action reserves the write lock and reads the table only after that,
 * inside the same transaction.
 */
function expectLockedBeforeReading(Closure $action, string $table): void
{
    $log = [];
    DB::listen(function ($query) use (&$log) {
        $log[] = [$query->sql, DB::transactionLevel()];
    });

    $action();

    $lock = array_find_key($log, fn (array $entry) => str_contains($entry[0], '1 = 0') && $entry[1] > 0);
    $read = array_find_key($log, fn (array $entry) => str_starts_with($entry[0], 'select') && str_contains($entry[0], 'from "'.Wirechat::formatTableName($table).'"') && $entry[1] > 0);

    expect($lock)->not->toBeNull()
        ->and($read)->not->toBeNull()
        ->and($read)->toBeGreaterThan($lock);
}

/** @return array{User, User, Conversation} */
function groupAndJoiner(bool $approval = false): array
{
    [$owner, $joiner] = User::factory()->count(2)->create();
    test()->actingAs($owner);
    $conversation = $owner->createGroup('Race');
    $conversation->group->forceFill(['admins_must_approve_new_members' => $approval])->save();

    return [$owner, $joiner, $conversation];
}

it('keeps an accepted conversation when a stale dismiss arrives', function () {
    [$sender, $recipient] = User::factory()->count(2)->create();
    $this->actingAs($sender);
    $conversation = $sender->sendMessageRequestTo($recipient);
    $conversation->messages()->create(['participant_id' => $conversation->participant($sender)->id, 'body' => 'hello']);

    // Read before the other tab accepted.
    $stale = Wirechat::conversationModelClass()::findOrFail($conversation->id)->load('messageRequests');
    $conversation->acceptMessageRequestFor($recipient, $recipient);

    expect($stale->dismissMessageRequestFor($recipient, $recipient))->toBeNull()
        ->and($conversation->fresh())->not->toBeNull()
        ->and($conversation->messages()->withoutGlobalScopes()->count())->toBe(1);
});

it('does not accept a request that a stale tab already saw dismissed', function () {
    [$sender, $recipient] = User::factory()->count(2)->create();
    $this->actingAs($sender);
    $conversation = $sender->sendMessageRequestTo($recipient);
    $stale = Wirechat::conversationModelClass()::findOrFail($conversation->id)->load('messageRequests');
    $conversation->dismissMessageRequestFor($recipient, $recipient);

    expect(fn () => $stale->acceptMessageRequestFor($recipient, $recipient))->toThrow(HttpException::class)
        ->and(Wirechat::participantModelClass()::withoutGlobalScopes()->whereParticipantable($recipient)->count())->toBe(0);
});

it('does not approve a join request that was dismissed after it was looked up', function (string $action) {
    [$owner, $joiner, $conversation] = groupAndJoiner(approval: true);
    $request = $conversation->group->requestToJoin($joiner);
    $component = Livewire::actingAs($owner)->test(Requests::class, ['conversation' => $conversation]);

    raceAfter(
        fn (string $sql) => str_starts_with($sql, 'select * from "'.$request->getTable().'"') && str_contains($sql, '"id"'),
        fn () => DB::table($request->getTable())->where('id', $request->id)->update(['status' => JoinRequestStatus::DISMISSED->value]),
    );

    $component->call($action, ...($action === 'approve' ? [$request->id] : []));

    expect($joiner->belongsToConversation($conversation->fresh()))->toBeFalse()
        ->and($request->fresh()->status)->toBe(JoinRequestStatus::DISMISSED);
})->with(['approve', 'approveAll']);

it('closes every pending row of a requester at once', function (string $action) {
    [$owner, $joiner, $conversation] = groupAndJoiner(approval: true);
    $first = $conversation->group->requestToJoin($joiner);
    // Two rows could be stored before requests took turns.
    $second = $first->replicate();
    $second->save();

    Livewire::actingAs($owner)->test(Requests::class, ['conversation' => $conversation])->call($action, $second->id);

    expect($conversation->group->pendingJoinRequests()->count())->toBe(0);
})->with(['approve', 'dismiss']);

it('keeps one primary link when another appears while the dialog opens', function () {
    [$owner, , $conversation] = groupAndJoiner();
    $primaries = fn () => $conversation->group->inviteLinks()->active()->primary();

    raceAfter(
        fn (string $sql) => str_starts_with($sql, 'select') && str_contains($sql, '"is_primary"'),
        fn () => $conversation->group->inviteLinks()->create(['panel_id' => testPanelProvider()->getId(), 'token' => Invite::generateToken(), 'is_primary' => true]),
    );

    Livewire::actingAs($owner)->test(Links::class, ['conversation' => $conversation]);

    expect($primaries()->count())->toBe(1);
});

it('revokes every active primary link of the panel on reset', function () {
    [$owner, , $conversation] = groupAndJoiner();
    $create = fn (string $panel) => $conversation->group->inviteLinks()->create(['panel_id' => $panel, 'token' => Invite::generateToken(), 'is_primary' => true]);
    $create(testPanelProvider()->getId());
    $component = Livewire::actingAs($owner)->test(Links::class, ['conversation' => $conversation]);
    $other = $create('another-panel');
    $create(testPanelProvider()->getId());

    $component->call('resetLink');

    expect($conversation->group->inviteLinks()->active()->primary()->where('panel_id', testPanelProvider()->getId())->count())->toBe(1)
        ->and($other->fresh()->revoked_at)->toBeNull();
});

it('takes the write lock before deciding', function (string $case) {
    [$owner, $joiner, $conversation] = groupAndJoiner();
    $participant = fn () => tap($conversation->addParticipant($joiner))->load('conversation');

    [$action, $table] = match ($case) {
        'join request' => [fn () => $conversation->group->requestToJoin($joiner), 'join_requests'],
        'join' => [fn () => $conversation->join($joiner), 'participants'],
        'add member' => [fn () => $conversation->addParticipant($joiner), 'participants'],
        'ban' => [fn (): mixed => null, 'actions'],
        'lift ban' => [fn (): mixed => null, 'participants'],
    };

    if ($case === 'ban' || $case === 'lift ban') {
        $member = $participant();
        $action = $case === 'ban' ? fn () => $member->banByAdmin($owner) : fn () => $member->liftBanByAdmin();
    }

    expectLockedBeforeReading($action, $table);
})->with(['join request', 'join', 'add member', 'ban', 'lift ban']);

it('counts a release after locking the request row', function () {
    [$sender, $recipient] = User::factory()->count(2)->create();
    $this->actingAs($sender);
    $request = $sender->sendMessageRequestTo($recipient)->latestPendingMessageRequest();
    $request->reservePendingMessages(2, 10);

    $log = [];
    DB::listen(function ($query) use (&$log, $request) {
        if (str_contains($query->sql, '"'.$request->getTable().'"')) {
            $log[] = [strtok($query->sql, ' '), DB::transactionLevel()];
        }
    });

    $request->releasePendingMessages(1);

    expect($log[0])->toBe(['update', 1]);
});

it('answers a lock that does not clear with a toast instead of an error', function () {
    [, $joiner, $conversation] = groupAndJoiner();
    $invite = $conversation->group->inviteLinks()->create(['panel_id' => testPanelProvider()->getId(), 'token' => Invite::generateToken()]);
    $component = Livewire::actingAs($joiner)->test(Lobby::class, ['token' => $invite->token]);

    DB::listen(function ($query) {
        if (str_contains($query->sql, '1 = 0')) {
            throw new PDOException('SQLSTATE[HY000]: General error: 5 database is locked');
        }
    });

    $component->call('proceed')
        ->assertOk()
        ->assertDispatched('wirechat-toast', type: 'error', message: __('wirechat::errors.busy'));

    expect($joiner->belongsToConversation($conversation->fresh()))->toBeFalse();
});

it('goes on approving when one request meets a lock that does not clear', function () {
    [$owner, $joiner, $conversation] = groupAndJoiner(approval: true);
    $conversation->group->requestToJoin($joiner);
    $conversation->group->requestToJoin(User::factory()->create());
    $component = Livewire::actingAs($owner)->test(Requests::class, ['conversation' => $conversation]);

    $locks = 0;
    DB::listen(function ($query) use (&$locks) {
        // The first request fails on all three attempts.
        if (str_contains($query->sql, '1 = 0') && DB::transactionLevel() === 1 && ++$locks <= 3) {
            throw new PDOException('database is locked');
        }
    });

    $component->call('approveAll')->assertOk();

    expect($conversation->group->pendingJoinRequests()->count())->toBe(1)
        ->and($joiner->belongsToConversation($conversation->fresh()))->toBeFalse();
});
