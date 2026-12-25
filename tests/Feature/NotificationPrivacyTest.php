<?php

use Illuminate\Broadcasting\Broadcasters\LogBroadcaster;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Wirechat\Wirechat\Events\NotifyParticipant;
use Wirechat\Wirechat\Http\Resources\ParticipantResource;
use Wirechat\Wirechat\Jobs\NotifyParticipants;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Setting;
use Workbench\App\Models\User;

class NotificationTestRecipient extends User
{
    #[Override]
    protected $table = 'users';

    public function canAccessConversation(Conversation $conversation): bool
    {
        return $this->name !== 'Restricted recipient' && parent::canAccessConversation($conversation);
    }
}

test('notification jobs and broadcasts honor current conversation access', function () {
    $sender = User::factory()->create();
    $recipient = NotificationTestRecipient::findOrFail(User::factory()->create()->getKey());
    $conversation = $sender->createGroup('Test group');
    $participant = $conversation->addParticipant($recipient);
    $message = $sender->sendMessageTo($conversation, 'Chat content');
    $job = new NotifyParticipants($conversation, $message);
    $event = new NotifyParticipant($participant, $message);

    expect($event->broadcastWhen())->toBeTrue();

    $recipient->update(['name' => 'Restricted recipient']);

    Event::fake([NotifyParticipant::class]);
    $job->handle();

    Event::assertNotDispatched(NotifyParticipant::class);
    expect($event->broadcastWhen())->toBeFalse()
        ->and((new NotifyParticipant($recipient, $message))->broadcastWhen())->toBeFalse();
});

test('authorized notifications still deliver the existing payload and preferences', function () {
    $recorder = new class(app('log')) extends LogBroadcaster
    {
        public array $notifications = [];

        public function broadcast(array $channels, $event, array $payload = []): void
        {
            $this->notifications[] = [
                'event' => $event,
                'payload' => json_decode(json_encode($payload, JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR),
            ];
        }
    };

    config()->set('broadcasting.default', 'recording');
    config()->set('broadcasting.connections.recording', ['driver' => 'recording']);
    Broadcast::extend('recording', fn () => $recorder);

    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    $recipient->wirechatSettings()->create(['data' => ['notification_previews_enabled' => false]]);
    $conversation = $sender->createGroup('Test group');
    $participant = $conversation->addParticipant($recipient);
    $message = $sender->sendMessageTo($conversation, 'Chat content');

    (new NotifyParticipants($conversation, $message))->handle();

    expect($recorder->notifications)->toHaveCount(1)
        ->and($recorder->notifications[0]['event'])->toBe(NotifyParticipant::class);

    $payload = $recorder->notifications[0]['payload'];

    expect($payload['message']['id'])->toBe($message->getKey())
        ->and($payload['message']['conversation_id'])->toBe($conversation->getKey())
        ->and($payload['message']['body'])->toBe('Chat content')
        ->and($payload['message']['sendable']['id'])->toBe($sender->getKey())
        ->and($payload['notification'])->toBe([
            'enabled' => true,
            'show_preview' => false,
            'sound' => true,
            'conversation_name' => 'Test group',
            'conversation_avatar_url' => null,
        ])
        ->and($payload['is_request'])->toBeFalse();

    $participant->update(['exited_at' => now()]);

    event(new NotifyParticipant($recipient, $message));
    (new NotifyParticipants($conversation, $message))->handle();

    expect($recorder->notifications)->toHaveCount(1);
});

/**
 * The message payload as a client receives it, after JSON serialization.
 *
 * @return array<string, mixed>
 */
function sentMessagePayload(NotifyParticipant $event): array
{
    return json_decode(json_encode($event->broadcastWith()['message'], JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR);
}

test('the sender last-read time is shared only while read receipts are on', function (bool $enabled) {
    $this->travelTo(now()->startOfSecond());

    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    $sender->wirechatSettings()->create(['data' => ['read_receipts_enabled' => $enabled]]);

    $conversation = $sender->createConversationWith($recipient);
    $message = $sender->sendMessageTo($conversation, 'hello');

    // Read after sending, at a time nothing else in the payload can share.
    $this->travel(5)->minutes();
    $conversation->markAsRead($sender);
    // Opening the chat also records activity.
    $conversation->participant($sender)->update(['last_active_at' => now()]);

    $stored = $conversation->participant($sender)->fresh();
    $payload = sentMessagePayload(new NotifyParticipant($recipient, $message->fresh()));

    foreach (['conversation_read_at', 'last_active_at', 'updated_at'] as $field) {
        expect($stored->{$field}?->equalTo(now()))->toBeTrue()
            ->and($payload['participant'])->toHaveKey($field)
            ->and($payload['participant'][$field])->toBe($enabled ? $stored->{$field}->toJSON() : null);
    }

    expect(str_contains(json_encode($payload, JSON_THROW_ON_ERROR), now()->toJSON()))->toBe($enabled);
})->with([true, false]);

test('activity times stay hidden with read receipts off before anything was read', function () {
    $sender = User::factory()->create();
    $sender->wirechatSettings()->create(['data' => ['read_receipts_enabled' => false]]);
    $conversation = $sender->createConversationWith(User::factory()->create());
    $sender->sendMessageTo($conversation, 'hello');

    $participant = $conversation->participant($sender)->fresh();

    expect($participant->conversation_read_at)->toBeNull()
        ->and($participant->last_active_at)->not->toBeNull();

    $payload = (new ParticipantResource($participant))->resolve();

    expect($payload['last_active_at'])->toBeNull()
        ->and($payload['updated_at'])->toBeNull();
});

test('resolving read receipts does not add the participantable to the payload', function (bool $enabled) {
    $sender = User::factory()->create();
    $sender->wirechatSettings()->create(['data' => ['read_receipts_enabled' => $enabled]]);
    $conversation = $sender->createConversationWith(User::factory()->create());
    $conversation->markAsRead($sender);

    $participant = $conversation->participant($sender)->fresh();
    $payload = (new ParticipantResource($participant))->resolve();

    expect($payload)->not->toHaveKey('participantable')
        ->and($payload['conversation_read_at'] !== null)->toBe($enabled)
        ->and($participant->relationLoaded('participantable'))->toBeFalse();
})->with([true, false]);

test('turning read receipts off keeps the owner unread count working', function () {
    $sender = User::factory()->create();
    $owner = User::factory()->create();
    $owner->wirechatSettings()->create(['data' => ['read_receipts_enabled' => false]]);
    $conversation = $sender->createConversationWith($owner);

    $this->travel(1)->minutes();
    $sender->sendMessageTo($conversation, 'hello');

    expect($conversation->getUnreadCountFor($owner))->toBe(1);

    $this->travel(1)->minutes();
    $conversation->markAsRead($owner);

    expect($conversation->getUnreadCountFor($owner))->toBe(0);
});

test('notifying many recipients reads the sender settings once', function () {
    $sender = User::factory()->create();
    $sender->wirechatSettings()->create(['data' => ['read_receipts_enabled' => false]]);
    $conversation = $sender->createGroup('Test group');

    foreach (User::factory()->count(3)->create() as $recipient) {
        $conversation->addParticipant($recipient);
    }

    $conversation->markAsRead($sender);
    $message = $sender->sendMessageTo($conversation, 'hello');

    config()->set('broadcasting.default', 'log');
    $table = (new Setting)->getTable();
    $senderQueries = 0;

    DB::listen(function ($query) use ($table, $sender, &$senderQueries) {
        // The eager-load form binds only the owner type and inlines the key.
        if (str_contains($query->sql, $table)
            && (in_array($sender->getKey(), $query->bindings, true) || str_contains($query->sql, 'in ('.$sender->getKey().')'))) {
            $senderQueries++;
        }
    });

    (new NotifyParticipants($conversation, $message->fresh()))->handle();

    expect($senderQueries)->toBe(1);
});

test('a pending message request can still notify its recipient', function () {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    $conversation = $sender->sendMessageRequestTo($recipient);
    $message = $sender->sendMessageTo($conversation, 'Request content');

    $event = new NotifyParticipant($recipient, $message);
    $payload = $event->broadcastWith();

    expect($event->broadcastWhen())->toBeTrue()
        ->and($payload['is_request'])->toBeTrue()
        ->and($payload['message']['body'])->toBe('Request content');
});
