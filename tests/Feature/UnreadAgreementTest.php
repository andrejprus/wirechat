<?php

/**
 * Every way of counting unread messages gives the same answer for the viewer.
 */

use App\Models\User;
use Illuminate\Support\Carbon;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;

/** @return array<string, int|bool> */
function unreadEveryWay(Conversation $conversation, User $viewer): array
{
    $fresh = fn () => Conversation::query()->findOrFail($conversation->id);
    $listed = fn () => Conversation::query()->whereKey($conversation->id);
    $loaded = fn (?Closure $constraint = null) => $fresh()->load(['messages' => $constraint ?? fn ($query) => $query]);
    $partial = fn ($query) => $query->orderByDesc('id')->limit(1);

    return [
        'getUnreadCountFor' => $fresh()->getUnreadCountFor($viewer),
        'getUnreadCountFor, messages loaded' => $loaded()->getUnreadCountFor($viewer),
        'getUnreadCountFor, part loaded' => $loaded($partial)->getUnreadCountFor($viewer),
        'unreadMessages' => $fresh()->unreadMessages($viewer)->count(),
        'unreadMessages, messages loaded' => $loaded()->unreadMessages($viewer)->count(),
        'unreadMessages, part loaded' => $loaded($partial)->unreadMessages($viewer)->count(),
        'withUnreadCountFor' => (int) $listed()->withUnreadCountFor($viewer)->first()->unread_messages_count,
        'unreadCountSubqueryFor' => (int) $listed()->addSelect(['n' => Conversation::unreadCountSubqueryFor($viewer)])->first()->n,
        'withUnreadExistsFor' => (bool) $listed()->withUnreadExistsFor($viewer)->first()->has_unread_messages,
        'unreadExistsSubqueryFor' => (bool) $listed()->addSelect(['n' => Conversation::unreadExistsSubqueryFor($viewer)])->first()->n,
        'getUnreadCount' => $viewer->getUnreadCount($fresh()),
    ];
}

function expectUnread(Conversation $conversation, User $viewer, int $count): void
{
    test()->actingAs($viewer);

    foreach (unreadEveryWay($conversation, $viewer) as $way => $result) {
        expect($result)->toBe(str_contains($way, 'Exists') ? $count > 0 : $count, $way);
    }
}

function unreadMessageAt(Conversation $conversation, User $sender, int $minute)
{
    return Wirechat::messageModelClass()::forceCreate([
        'conversation_id' => $conversation->id,
        'participant_id' => $conversation->participant($sender)->id,
        'body' => "at {$minute}",
        'created_at' => Carbon::parse('2026-03-01 00:00:00')->addMinutes($minute),
        'updated_at' => Carbon::parse('2026-03-01 00:00:00')->addMinutes($minute),
    ]);
}

it('counts the same every way', function () {
    [$me, $other, $third] = User::factory(3)->create()->all();
    $group = $me->createGroup('Unread');
    $group->addParticipant($other);
    $group->addParticipant($third);
    $second = $me->createConversationWith($other);
    $mine = $group->participant($me);

    $messages = array_map(fn (int $minute) => unreadMessageAt($group, $minute % 2 ? $other : $third, $minute), range(1, 6));
    unreadMessageAt($group, $me, 7);
    unreadMessageAt($second, $other, 1);
    unreadMessageAt($second, $other, 2);

    // Never read: everything of the others.
    expectUnread($group, $me, 6);

    // Read at the date of the second message, which is read.
    $mine->update(['conversation_read_at' => $messages[1]->created_at]);
    expectUnread($group, $me, 4);

    $this->actingAs($me);
    $messages[2]->deleteFor($me);
    expectUnread($group, $me, 3);

    $mine->update(['conversation_cleared_at' => $messages[3]->created_at]);
    expectUnread($group, $me, 2);

    // A sender who left takes their messages along.
    $group->participant($third)->exitConversation();
    expectUnread($group, $me, 1);

    expect(Conversation::getTotalUnreadCountFor($me))->toBe(3)
        ->and($me->getUnreadCount())->toBe(3);

    $mine->update(['conversation_read_at' => now()]);
    expectUnread($group, $me, 0);
    expect(Conversation::getTotalUnreadCountFor($me))->toBe(2);
});

it('counts nothing for somebody who is no member', function () {
    [$me, $other, $stranger] = User::factory(3)->create()->all();
    $conversation = $me->createConversationWith($other);
    unreadMessageAt($conversation, $other, 1);

    expectUnread($conversation, $stranger, 0);
    expect(Conversation::getTotalUnreadCountFor($stranger))->toBe(0);
});
