<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Wirechat\Wirechat\Models\Invite;

beforeEach(fn () => testPanelProvider()->groupInvitations()->registerRoutes(true));

/** Runs the callback and counts the reads of the invites table. */
function countInviteQueries(Closure $callback): int
{
    DB::flushQueryLog();
    DB::enableQueryLog();
    $callback();
    DB::disableQueryLog();

    $table = (new Invite)->getTable();

    return collect(DB::getQueryLog())
        ->filter(fn (array $query): bool => str_starts_with($query['query'], 'select') && str_contains($query['query'], $table))
        ->count();
}

test('an invite previewed twice in one request is queried once', function () {
    $owner = User::factory()->create();
    $link = testPanelProvider()->inviteRouteIfRegistered(primaryInviteFor($owner)->token);
    $conversation = $owner->createConversationWith(User::factory()->create());
    $first = $owner->sendMessageTo($conversation, $link);
    $second = $owner->sendMessageTo($conversation, $link);

    $queries = countInviteQueries(function () use ($first, $second) {
        expect($first->groupInvitePreview(testPanelProvider()))->not->toBeNull()
            ->and($second->groupInvitePreview(testPanelProvider()))->not->toBeNull();
    });

    expect($queries)->toBe(1);
});

test('an unknown invite previewed twice in one request is queried once', function () {
    $owner = User::factory()->create();
    $conversation = $owner->createConversationWith(User::factory()->create());
    $message = $owner->sendMessageTo($conversation, testPanelProvider()->inviteRouteIfRegistered(Invite::generateToken()));

    $queries = countInviteQueries(function () use ($message) {
        expect($message->groupInvitePreview(testPanelProvider()))->toBeNull()
            ->and($message->groupInvitePreview(testPanelProvider()))->toBeNull();
    });

    expect($queries)->toBe(1);
});

test('an invite preview is not kept beyond the request or job', function () {
    $owner = User::factory()->create();
    $invite = primaryInviteFor($owner);
    $message = $owner->sendMessageTo(
        $owner->createConversationWith(User::factory()->create()),
        testPanelProvider()->inviteRouteIfRegistered($invite->token),
    );

    expect($message->groupInvitePreview(testPanelProvider())['name'])->toBe('Group');

    $invite->inviteable->update(['name' => 'Renamed']);
    // What the framework does between requests and queued jobs.
    app()->forgetScopedInstances();

    expect($message->groupInvitePreview(testPanelProvider())['name'])->toBe('Renamed');

    $invite->delete();
    app()->forgetScopedInstances();

    expect($message->groupInvitePreview(testPanelProvider()))->toBeNull();
});
