<?php

use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Wirechat\Wirechat\Events\NotifyParticipant;
use Wirechat\Wirechat\Jobs\DeleteExpiredMessagesJob;
use Wirechat\Wirechat\Jobs\NotifyParticipants;
use Wirechat\Wirechat\Models\Message;

// Carbon 3 (Laravel 12 guide): diffIn*() returns a signed float.

function notificationJobAged(int $seconds): NotifyParticipants
{
    test()->freezeSecond();

    $sender = User::factory()->create();
    $message = $sender->sendMessageTo(User::factory()->create(), 'hello');

    Event::fake([NotifyParticipant::class]);
    $job = (new NotifyParticipants($message->conversation, $message))->withFakeQueueInteractions();

    test()->travel($seconds)->seconds();

    return $job;
}

test('a notification job up to 60 seconds after the message still notifies', function (int $seconds) {
    $job = notificationJobAged($seconds);

    $job->handle();

    Event::assertDispatchedTimes(NotifyParticipant::class, 1);
    $job->assertNotDeleted();
})->with([0, 59, 60]);

test('a notification job older than 60 seconds is deleted without notifying', function (int $seconds) {
    Log::spy();
    $job = notificationJobAged($seconds);

    $job->handle();

    Event::assertNotDispatched(NotifyParticipant::class);
    $job->assertDeleted();
    Log::shouldHaveReceived('error')->with("Participants not notified : Job older than {$seconds}seconds")->once();
})->with([61, 3600]);

test('a disappearing message is removed only after its duration', function (int $seconds, int $left) {
    $this->freezeSecond();

    $sender = User::factory()->create();
    $conversation = $sender->sendMessageTo(User::factory()->create(), 'first')->conversation;
    $conversation->turnOnDisappearing(3600);
    $this->travel(1)->seconds();
    $message = $sender->sendMessageTo($conversation, 'gone later');

    $this->travel($seconds)->seconds();
    (new DeleteExpiredMessagesJob)->handle();

    expect(Message::withoutGlobalScopes()->withTrashed()->whereKey($message->getKey())->count())->toBe($left);
})->with([
    'inside the duration' => [3600, 1],
    'past the duration' => [3601, 0],
]);
