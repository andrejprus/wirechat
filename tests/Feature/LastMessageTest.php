<?php

/**
 * The preview of a conversation is the newest message of its history, which is
 * ordered by `created_at`, then by key: not the message with the highest key.
 */

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Wirechat\Wirechat\Enums\MessageRequestStatus;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Livewire\Chats\Requests;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Tests\Support\OwnLastMessageConversation;

function lastMessageSend(Conversation $conversation, User $sender, string $body, string $at): Message
{
    return Wirechat::messageModelClass()::forceCreate([
        'conversation_id' => $conversation->id,
        'participant_id' => $conversation->participant($sender)->id,
        'body' => $body,
        'created_at' => Carbon::parse($at),
        'updated_at' => Carbon::parse($at),
    ]);
}

function lastOfHistory(Conversation $conversation): ?int
{
    return $conversation->messages()->orderByDesc('created_at')->orderByDesc('id')->first()?->id;
}

/** What each way of reading the last message gives. */
function lastMessageEveryWay(Conversation $conversation): array
{
    $listed = Conversation::query()->withLastMessageId()->whereKey($conversation->id)->get();
    Conversation::loadLastMessages($listed);

    return [
        'lazy' => $conversation->fresh()->lastMessage?->id,
        'eager' => Conversation::query()->with('lastMessage')->findOrFail($conversation->id)->lastMessage?->id,
        'list' => $listed->first()->lastMessage?->id,
    ];
}

beforeEach(function () {
    $this->me = User::factory()->create();
    $this->other = User::factory()->create(['name' => 'Peer']);
    $this->conversation = $this->me->createConversationWith($this->other);
    $this->actingAs($this->me);
});

it('takes the newest message by date, not the last one inserted', function () {
    $newest = lastMessageSend($this->conversation, $this->other, 'newest', '2026-03-02 10:00:00');
    $imported = lastMessageSend($this->conversation, $this->other, 'imported later', '2025-01-01 10:00:00');

    expect($imported->id)->toBeGreaterThan($newest->id)
        ->and(lastOfHistory($this->conversation))->toBe($newest->id)
        ->and(lastMessageEveryWay($this->conversation))->toBe(['lazy' => $newest->id, 'eager' => $newest->id, 'list' => $newest->id]);
});

it('takes the higher key of two messages of the same second', function () {
    lastMessageSend($this->conversation, $this->other, 'one', '2026-03-02 10:00:00');
    $second = lastMessageSend($this->conversation, $this->other, 'two', '2026-03-02 10:00:00');
    lastMessageSend($this->conversation, $this->other, 'older', '2026-03-01 10:00:00');

    expect(lastMessageEveryWay($this->conversation))->toBe(['lazy' => $second->id, 'eager' => $second->id, 'list' => $second->id])
        ->and(lastOfHistory($this->conversation))->toBe($second->id);
});

it('falls back to the newest message the viewer still sees', function () {
    $kept = lastMessageSend($this->conversation, $this->other, 'kept', '2026-03-01 10:00:00');
    $removed = lastMessageSend($this->conversation, $this->other, 'removed for me', '2026-03-03 10:00:00');
    lastMessageSend($this->conversation, $this->other, 'oldest', '2026-02-01 10:00:00');
    $removed->deleteFor($this->me);

    expect(lastMessageEveryWay($this->conversation))->toBe(['lazy' => $kept->id, 'eager' => $kept->id, 'list' => $kept->id]);

    $this->conversation->clearFor($this->me);

    expect(lastMessageEveryWay($this->conversation))->toBe(['lazy' => null, 'eager' => null, 'list' => null]);
});

it('shows the newest message by date in the chat list', function () {
    lastMessageSend($this->conversation, $this->other, 'Newest preview', '2026-03-02 10:00:00');
    lastMessageSend($this->conversation, $this->other, 'Imported history', '2025-01-01 10:00:00');

    Livewire::test(Chats::class)->assertSee('Newest preview')->assertDontSee('Imported history');
});

it('shows the newest message by date in the message requests', function () {
    testPanelProvider()->messageRequests();
    Wirechat::messageRequestModelClass()::forceCreate([
        'conversation_id' => $this->conversation->id,
        'sender_id' => $this->other->id,
        'sender_type' => $this->other->getMorphClass(),
        'recipient_id' => $this->me->id,
        'recipient_type' => $this->me->getMorphClass(),
        'status' => MessageRequestStatus::PENDING,
    ]);
    lastMessageSend($this->conversation, $this->other, 'Newest request text', '2026-03-02 10:00:00');
    lastMessageSend($this->conversation, $this->other, 'Imported request text', '2025-01-01 10:00:00');

    Livewire::test(Requests::class)->assertSee('Newest request text')->assertDontSee('Imported request text');
});

it('sets the last message of a whole list without a query for each conversation', function () {
    foreach (User::factory(3)->create() as $peer) {
        $conversation = $this->me->createConversationWith($peer);
        lastMessageSend($conversation, $peer, 'hello', '2026-03-02 10:00:00');
    }

    $listed = Conversation::query()->withLastMessageId()->get();

    // The messages, their senders and those accounts; the empty conversation gets null.
    $this->expectsDatabaseQueryCount(3);
    Conversation::loadLastMessages($listed);

    expect($listed->every->relationLoaded('lastMessage'))->toBeTrue()
        ->and($listed->pluck('lastMessage')->filter())->toHaveCount(3)
        ->and($listed->first()->getAttributes())->not->toHaveKey('wirechat_last_message_id')
        ->and($listed->pluck('lastMessage.participant.participantable')->filter())->toHaveCount(3);
});

it('keeps the last message of a conversation that is listed twice', function () {
    $message = lastMessageSend($this->conversation, $this->other, 'hello', '2026-03-02 10:00:00');
    $listed = Conversation::query()->withLastMessageId()->findOrFail($this->conversation->id);

    Conversation::loadLastMessages([$listed, $listed]);

    expect($listed->lastMessage?->id)->toBe($message->id);
});

it('loads the relation of a conversation queried without the key, and can run again', function () {
    $message = lastMessageSend($this->conversation, $this->other, 'hello', '2026-03-02 10:00:00');
    $plain = Conversation::query()->findOrFail($this->conversation->id);
    $listed = Conversation::query()->withLastMessageId()->findOrFail($this->conversation->id);

    Conversation::loadLastMessages([$plain, $listed]);

    expect($plain->lastMessage?->id)->toBe($message->id)
        ->and($listed->lastMessage?->id)->toBe($message->id);

    Conversation::loadLastMessages([$listed]);

    expect($listed->lastMessage?->id)->toBe($message->id);
});

it('loads an overridden lastMessage relation instead', function () {
    config(['wirechat.models.conversation' => OwnLastMessageConversation::class]);
    lastMessageSend($this->conversation, $this->other, 'first by key', '2026-03-02 10:00:00');
    $imported = lastMessageSend($this->conversation, $this->other, 'highest key', '2025-01-01 10:00:00');

    $listed = OwnLastMessageConversation::query()->withLastMessageId()->whereKey($this->conversation->id)->get();
    Conversation::loadLastMessages($listed);

    expect($listed->first()->lastMessage->id)->toBe($imported->id);
});

it('finds the listed last message through the history index', function () {
    $sql = Conversation::query()->withLastMessageId()->toRawSql();

    $plan = collect(DB::select('explain query plan '.$sql))->pluck('detail')->implode("\n");

    expect($plan)->toContain(Wirechat::formatTableName('messages_conv_date_idx'))
        ->not->toContain('USE TEMP B-TREE FOR ORDER BY');
})->skip(fn () => DB::getDriverName() !== 'sqlite', 'reads the query plan of SQLite');

it('takes the latest message of a participant by date, then by key', function () {
    $sender = $this->conversation->participant($this->other);

    lastMessageSend($this->conversation, $this->other, 'one', '2026-03-02 10:00:00');
    $newest = lastMessageSend($this->conversation, $this->other, 'two, same second', '2026-03-02 10:00:00');
    $imported = lastMessageSend($this->conversation, $this->other, 'imported later', '2025-01-01 10:00:00');
    lastMessageSend($this->conversation, $this->me, 'of the other participant', '2026-03-03 10:00:00');

    expect($imported->id)->toBeGreaterThan($newest->id)
        ->and($sender->fresh()->latestMessage?->id)->toBe($newest->id)
        ->and($sender->newQuery()->with('latestMessage')->findOrFail($sender->id)->latestMessage?->id)->toBe($newest->id);
});
