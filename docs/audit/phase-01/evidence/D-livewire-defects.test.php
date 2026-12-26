<?php

/*
 * Phase 01 audit reproductions (agent D). Each test asserts the CURRENT behavior at
 * b7e36f4: a pass means the suspected defect is present. Copy into tests/Feature/ to run.
 */

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Wirechat\Wirechat\Events\NotifyParticipant;
use Wirechat\Wirechat\Jobs\NotifyParticipants;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;

beforeEach(fn () => Queue::fake());
afterEach(fn () => Carbon::setTestNow());

function auditIds($chat): array
{
    return collect($chat->get('loadedMessages'))->flatten(1)->pluck('id')->values()->all();
}

function auditPair(): array
{
    $user = User::factory()->create();
    $peer = User::factory()->create();

    return [$user, $peer, $user->createConversationWith($peer)];
}

test('LW-001 own message rendered before an earlier peer event is duplicated by loadNewer', function () {
    [$user, $peer, $conversation] = auditPair();
    $peer->sendMessageTo($conversation, 'first');
    $chat = Livewire::actingAs($user)->test(Chat::class, ['conversation' => $conversation->getKey()]);

    $theirs = $peer->sendMessageTo($conversation, 'peer message, event not yet delivered');
    $chat->set('body', 'mine')->call('sendMessage');
    $chat->call('appendNewMessage', ['message' => ['conversation_id' => $conversation->getKey(), 'id' => $theirs->getKey()]]);

    $ids = auditIds($chat);
    dump(['after event' => $ids, 'canLoadNewer' => $chat->get('canLoadNewer')]);
    $chat->call('loadNewer');
    dump(['after loadNewer' => auditIds($chat)]);

    expect(auditIds($chat))->not->toBe(array_values(array_unique(auditIds($chat))));
});

test('LW-002 deleting the newest message leaves canLoadNewer true', function (string $action) {
    [$user, , $conversation] = auditPair();
    $user->sendMessageTo($conversation, 'one');
    $last = $user->sendMessageTo($conversation, 'two');
    $chat = Livewire::actingAs($user)->test(Chat::class, ['conversation' => $conversation->getKey()])
        ->assertSet('canLoadNewer', false)
        ->call($action, encrypt($last->getKey()));

    expect($chat->get('canLoadNewer'))->toBeTrue();
})->with(['deleteForMe', 'deleteForEveryone']);

test('LW-003 author ignores the delete event when a group admin deletes their message', function (bool $alreadyDeleted) {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $conversation = $owner->createGroup('Audit');
    $conversation->addParticipant($member);
    $message = $member->sendMessageTo($conversation, 'member text');

    $chat = Livewire::actingAs($member)->test(Chat::class, ['conversation' => $conversation->getKey()]);
    $event = ['message' => ['id' => $message->getKey(), 'conversation_id' => $conversation->getKey(), 'participant_id' => $message->participant_id]];

    // The server broadcasts before it deletes, so both orders are possible at the receiver.
    if ($alreadyDeleted) {
        Message::withoutGlobalScopes()->whereKey($message->getKey())->forceDelete();
    }

    $chat->call('removeDeletedMessage', $event);

    // No new HTML: the browser keeps showing the message.
    expect($chat->effects['html'] ?? null)->toBeNull();
})->with(['before the row is gone' => false, 'after the row is gone' => true]);

test('LW-004 reconnect catch-up marks messages beyond the window as read', function () {
    [$user, $peer, $conversation] = auditPair();
    $peer->sendMessageTo($conversation, 'loaded');
    Carbon::setTestNow(now()->addSecond());
    $chat = Livewire::actingAs($user)->test(Chat::class, ['conversation' => $conversation->getKey()]);
    Carbon::setTestNow(now()->addSecond());
    foreach (range(1, 25) as $i) {
        $peer->sendMessageTo($conversation, "missed {$i}");
    }
    Carbon::setTestNow(now()->addSecond());
    $chat->call('resyncConversation');

    dump(['loaded' => count(auditIds($chat)), 'canLoadNewer' => $chat->get('canLoadNewer'),
        'unread' => $conversation->fresh()->getUnreadCountFor($user)]);
    expect($chat->get('canLoadNewer'))->toBeTrue()
        ->and($conversation->fresh()->getUnreadCountFor($user))->toBe(0);
});

test('LW-005 after midnight a deleted message stays in the open chat', function () {
    Carbon::setTestNow('2026-03-10 23:59:00');
    [$user, , $conversation] = auditPair();
    $user->sendMessageTo($conversation, 'keep');
    $gone = $user->sendMessageTo($conversation, 'delete me');
    $chat = Livewire::actingAs($user)->test(Chat::class, ['conversation' => $conversation->getKey()]);

    Carbon::setTestNow('2026-03-11 00:01:00');
    $chat->call('deleteForMe', encrypt($gone->getKey()));

    dump(['groups' => collect($chat->get('loadedMessages'))->keys()->all(), 'ids' => auditIds($chat)]);
    expect(auditIds($chat))->toContain($gone->getKey());
});

test('LW-005b after midnight newer messages are merged into an older day group', function () {
    Carbon::setTestNow('2026-03-09 12:00:00');
    [$user, $peer, $conversation] = auditPair();
    $peer->sendMessageTo($conversation, 'day one');
    Carbon::setTestNow('2026-03-10 23:58:00');
    $peer->sendMessageTo($conversation, 'day two');
    $chat = Livewire::actingAs($user)->test(Chat::class, ['conversation' => $conversation->getKey()]);

    Carbon::setTestNow('2026-03-10 23:59:00');
    $late = $peer->sendMessageTo($conversation, 'day two, late');
    Carbon::setTestNow('2026-03-11 00:01:00');
    $chat->call('appendNewMessage', ['message' => ['conversation_id' => $conversation->getKey(), 'id' => $late->getKey()]]);

    $ids = auditIds($chat);
    dump(['groups' => collect($chat->get('loadedMessages'))->map(fn ($g) => $g->pluck('id')->all())->all(), 'canLoadNewer' => $chat->get('canLoadNewer')]);
    $sorted = $ids;
    sort($sorted);
    expect($ids)->not->toBe($sorted);
});

test('LW-006 text deleted for everyone stays visible as the quote of a reply', function () {
    [$user, $peer, $conversation] = auditPair();
    $secret = $user->sendMessageTo($conversation, 'audit-quoted-secret');
    Livewire::actingAs($peer)->test(Chat::class, ['conversation' => $conversation->getKey()])
        ->call('setReply', encrypt($secret->getKey()))->set('body', 'reply')->call('sendMessage');
    Livewire::actingAs($user)->test(Chat::class, ['conversation' => $conversation->getKey()])
        ->call('deleteForEveryone', encrypt($secret->getKey()));

    Livewire::actingAs($peer)->test(Chat::class, ['conversation' => $conversation->getKey()])
        ->assertSee('audit-quoted-secret');
});

test('LW-007 queries of one request grow with the number of loaded day groups', function () {
    $counts = [];
    foreach ([1, 10] as $days) {
        Carbon::setTestNow('2026-03-01 12:00:00');
        [$user, $peer, $conversation] = auditPair();
        foreach (range(0, 9) as $i) {
            Carbon::setTestNow(Carbon::parse('2026-03-01 12:00:00')->addDays($days === 1 ? 0 : $i)->addSeconds($i));
            $peer->sendMessageTo($conversation, "m{$i}");
        }
        $chat = Livewire::actingAs($user)->test(Chat::class, ['conversation' => $conversation->getKey()]);
        DB::flushQueryLog();
        DB::enableQueryLog();
        $chat->call('removeReply');
        $counts[$days] = count(DB::getQueryLog());
        DB::disableQueryLog();
    }
    dump($counts);
    expect($counts[10])->toBeGreaterThan($counts[1]);
});

test('LW-008 the loaded window has no upper bound', function () {
    [$user, $peer, $conversation] = auditPair();
    foreach (range(1, 120) as $i) {
        $peer->sendMessageTo($conversation, "m{$i}");
    }
    $chat = Livewire::actingAs($user)->test(Chat::class, ['conversation' => $conversation->getKey()]);
    foreach (range(1, 11) as $i) {
        $chat->call('loadOlder');
    }
    expect(auditIds($chat))->toHaveCount(120);
});

test('LW-009 after a jump, reconnect catch-up stops loading missed messages for good', function () {
    [$user, $peer, $conversation] = auditPair();
    $only = $peer->sendMessageTo($conversation, 'loaded');
    $chat = Livewire::actingAs($user)->test(Chat::class, ['conversation' => $conversation->getKey()])
        ->call('jumpToMessage', $only->getKey()); // already on screen, nothing is anchored away
    $missed = $peer->sendMessageTo($conversation, 'missed while offline');
    $chat->call('resyncConversation');

    expect(auditIds($chat))->not->toContain($missed->getKey())
        ->and($chat->get('anchorId'))->toBe($only->getKey());
});

test('LW-010 queries of the notify job grow per recipient', function () {
    Event::fake([NotifyParticipant::class]);
    $counts = [];
    foreach ([5, 45] as $size) {
        $owner = User::factory()->create();
        $conversation = $owner->createGroup("g{$size}");
        foreach (User::factory()->count($size)->create() as $member) {
            $conversation->addParticipant($member);
        }
        $message = $owner->sendMessageTo($conversation, 'hello');
        $job = new NotifyParticipants($conversation->fresh(), $message->fresh(), 'test');
        DB::flushQueryLog();
        DB::enableQueryLog();
        $job->handle();
        $counts[$size] = count(DB::getQueryLog());
        DB::disableQueryLog();
    }
    dump($counts);
    expect(($counts[45] - $counts[5]) / 40)->toBeGreaterThan(1);
});

test('LW-011 createGroup leaves a group without owner when saving the photo fails', function () {
    $owner = User::factory()->create();
    Storage::fake(Wirechat\Wirechat\Facades\Wirechat::storage()->disk());
    Attachment::creating(function () {
        throw new RuntimeException('audit: attachment insert failed');
    });

    expect(fn () => $owner->createGroup('partial', null, UploadedFile::fake()->create('p.png', 1, 'image/png')))
        ->toThrow(RuntimeException::class);

    $conversation = Conversation::withoutGlobalScopes()->latest('id')->first();
    expect($conversation)->not->toBeNull()
        ->and($conversation->participants()->count())->toBe(0);
});

test('LW-012 one chat mount runs a message count that nothing reads', function () {
    [$user, $peer, $conversation] = auditPair();
    $peer->sendMessageTo($conversation, 'x');
    DB::enableQueryLog();
    Livewire::actingAs($user)->test(Chat::class, ['conversation' => $conversation->getKey()]);
    $counts = collect(DB::getQueryLog())->pluck('query')
        ->filter(fn (string $sql) => str_contains($sql, 'count(*)') && str_contains($sql, 'messages'));
    dump(['queries in one mount' => count(DB::getQueryLog())]);
    DB::disableQueryLog();
    expect($counts)->not->toBeEmpty();
});
