<?php

use App\Models\Admin;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Queue;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Tests\Support\PerformanceFixtures as Fixtures;
use Wirechat\Wirechat\Tests\Support\QueryProbe;

class CustomReadStatusConversation extends Conversation
{
    public function getUnreadCountFor(Model $model): int
    {
        return 0;
    }
}

beforeEach(function () {
    Queue::fake();
    $this->viewer = User::factory()->create();
    $this->chat = $this->viewer->createGroup('Archive');
    $this->reader = $this->chat->participant($this->viewer);
    // Same numeric key, different morph type.
    $this->author = $this->chat->addParticipant(Admin::factory()->create(['id' => $this->viewer->getKey()]));
    Fixtures::messages($this->author, 100);
    $this->actingAs($this->viewer);
    $this->reader->update(['conversation_read_at' => $this->chat->messages()->findOrFail(40)->created_at]);
});

it('counts all 60 unread after the read timestamp even when a window contains only 0 or 10', function (string $window) {
    $chat = $this->chat->fresh();
    match ($window) {
        'empty' => $chat->setRelation('messages', $chat->messages()->getRelated()->newCollection()),
        'recent' => $chat->load(['messages' => fn ($q) => $q->latest('id')->limit(10)]),
        'old' => $chat->load(['messages' => fn ($q) => $q->oldest('id')->limit(10)]),
        'filtered participants' => $chat->load(['participants' => fn ($q) => $q->whereKey($this->author->id)]),
        'partial marker' => $chat->load('participants:id,conversation_id,participantable_type,participantable_id'),
        'full' => $chat->load(['participants', 'messages']),
        default => null,
    };
    $relations = $chat->getRelations();
    expect($chat->getUnreadCountFor($this->viewer))->toBe(60)
        ->and($chat->unreadMessages($this->viewer)->pluck('id')->sort()->values()->all())->toBe(range(41, 100))
        ->and($chat->getRelations())->toBe($relations)
        ->and(Conversation::getTotalUnreadCountFor($this->viewer))->toBe(60);
    $listed = Conversation::query()->select('id')->withUnreadCountFor($this->viewer, 'unseen')
        ->withUnreadExistsFor($this->viewer, 'has_unseen')->findOrFail($chat->id);
    expect((int) $listed->unseen)->toBe(60)->and((int) $listed->has_unseen)->toBe(1);
})->with(['none', 'full', 'recent', 'old', 'empty', 'filtered participants', 'partial marker']);

it('respects soft deletes, same-second markers and an exited reader', function () {
    $this->chat->messages()->findOrFail(100)->delete();
    Fixtures::messages($this->reader, 2, 102);
    expect($this->chat->getUnreadCountFor($this->viewer))->toBe(59);
    $this->reader->update(['exited_at' => now()]);
    $listed = Conversation::query()->withUnreadCountFor($this->viewer)->withUnreadExistsFor($this->viewer)
        ->findOrFail($this->chat->id);
    expect($listed->getUnreadCountFor($this->viewer))->toBe(0)
        ->and($listed->unreadMessages($this->viewer))->toBeEmpty()
        ->and((int) $listed->unread_messages_count)->toBe(0)
        ->and($listed->has_unread_messages)->toBeNull()
        ->and(Conversation::getTotalUnreadCountFor($this->viewer))->toBe(0);
});

it('answers message read status with an existence check and respects a host count override', function () {
    $message = $this->chat->messages()->oldest('id')->firstOrFail()->setRelation('conversation', $this->chat);
    [$read, $metrics] = app(QueryProbe::class)->measure(fn () => $message->readBy($this->viewer), profile: true);
    expect($read)->toBeFalse()
        ->and($metrics['models'])->toBe(0)
        ->and($metrics['statements'][1]['sql'])->toStartWith('select exists(');

    $host = (new CustomReadStatusConversation)->setRawAttributes($this->chat->getAttributes(), true);
    expect($message->setRelation('conversation', $host)->readBy($this->viewer))->toBeTrue();
    $this->reader->update(['conversation_read_at' => $this->chat->messages()->max('created_at')]);
    expect($message->setRelation('conversation', $this->chat)->readBy($this->reader))->toBeTrue();
});

it('does not use a historical membership to count unread messages in a queue context', function () {
    $this->reader->update(['exited_at' => now()]);
    auth()->logout();
    $chat = $this->chat->fresh(['participants' => fn ($q) => $q->withExited()]);
    expect($chat->participants)->toHaveCount(2)
        ->and($chat->getUnreadCountFor($this->viewer))->toBe(0)
        ->and($chat->unreadMessages($this->viewer))->toBeEmpty()
        ->and(Conversation::getTotalUnreadCountFor($this->viewer))->toBe(0);
});

it('rechecks a read marker after a second instance advances it or removes membership', function () {
    $chat = $this->chat->fresh(['participants']);
    $this->reader->update(['conversation_read_at' => $this->chat->messages()->findOrFail(80)->created_at]);
    expect($chat->getUnreadCountFor($this->viewer))->toBe(20);
    $this->reader->removeByAdmin($this->author->participantable);
    auth()->logout();
    expect($chat->getUnreadCountFor($this->viewer))->toBe(0);
});
