<?php

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Broadcasting\Broadcasters\LogBroadcaster;
use Illuminate\Broadcasting\BroadcastEvent;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\LostConnectionException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Wirechat\Wirechat\Events\MessageCreated;
use Wirechat\Wirechat\Events\MessageReactionUpdated;
use Wirechat\Wirechat\Events\MessageUpdated;
use Wirechat\Wirechat\Events\NotifyParticipant;
use Wirechat\Wirechat\Jobs\BroadcastMessage;
use Wirechat\Wirechat\Jobs\DeleteConversationJob;
use Wirechat\Wirechat\Jobs\DeleteExpiredMessagesJob;
use Wirechat\Wirechat\Jobs\NotifyParticipants;
use Wirechat\Wirechat\Jobs\Support\QueueFailure;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Notifications\NewMessageNotification;

// Everything here runs through "queue:work" on the database queue: no Queue or Notification fakes.

/** Records what reaches the broadcaster and throws what the test lines up. */
class ScriptedBroadcaster extends LogBroadcaster
{
    /** @var list<Throwable|null> */
    public array $script = [];

    public ?Throwable $always = null;

    /** @var list<string> */
    public array $sent = [];

    public int $calls = 0;

    public function broadcast(array $channels, $event, array $payload = []): void
    {
        $this->calls++;

        if ($failure = array_shift($this->script) ?? $this->always) {
            throw $failure;
        }

        $this->sent[] = (string) $channels[0];
    }
}

class QueuedNewMessageNotification extends NewMessageNotification implements ShouldQueue
{
    public static ?Throwable $failure = null;

    public static int $attempts = 0;

    public function via(object $notifiable): array
    {
        return ['broadcast'];
    }

    public function toBroadcast($notifiable)
    {
        self::$attempts++;

        if (self::$failure !== null) {
            throw self::$failure;
        }

        return parent::toBroadcast($notifiable);
    }
}

beforeEach(function () {
    $this->freezeSecond();

    // extend() rebinds the closure to the manager, so it captures a variable.
    $broadcaster = $this->broadcaster = new ScriptedBroadcaster(app('log'));
    config()->set('broadcasting.default', 'scripted');
    config()->set('broadcasting.connections.scripted', ['driver' => 'scripted']);
    Broadcast::extend('scripted', fn () => $broadcaster);

    Schema::create('jobs', function (Blueprint $table) {
        $table->id();
        $table->string('queue')->index();
        $table->longText('payload');
        $table->unsignedSmallInteger('attempts');
        $table->unsignedInteger('reserved_at')->nullable();
        $table->unsignedInteger('available_at');
        $table->unsignedInteger('created_at');
    });
    Schema::create('failed_jobs', function (Blueprint $table) {
        $table->id();
        $table->string('uuid')->unique();
        $table->text('connection');
        $table->text('queue');
        $table->longText('payload');
        $table->longText('exception');
        $table->timestamp('failed_at')->useCurrent();
    });
    config()->set('queue.connections.database', [
        'driver' => 'database', 'connection' => 'testbench', 'table' => 'jobs', 'queue' => 'default', 'retry_after' => 90,
    ]);
    config()->set('queue.failed', ['driver' => 'database-uuids', 'database' => 'testbench', 'table' => 'failed_jobs']);

    testPanelProvider()->messagesQueue('wc-messages')->eventsQueue('wc-events');

    $this->sender = User::factory()->create();
    $this->recipient = User::factory()->create();
    $this->message = $this->sender->sendMessageTo($this->recipient, 'TOP-SECRET-BODY');
    $this->conversation = $this->message->conversation;
    $this->broadcaster->calls = 0;
    $this->broadcaster->sent = [];

    config()->set('queue.default', 'database');
    QueuedNewMessageNotification::$failure = null;
    QueuedNewMessageNotification::$attempts = 0;
});

function work(string $queues = 'wc-messages,wc-events,default'): void
{
    Artisan::call('queue:work', ['connection' => 'database', '--once' => true, '--sleep' => 0, '--queue' => $queues]);
}

/** @return array{pending: int, failed: int} */
function queueState(): array
{
    return ['pending' => DB::table('jobs')->count(), 'failed' => DB::table('failed_jobs')->count()];
}

function retryDelay(): int
{
    return (int) DB::table('jobs')->value('available_at') - now()->getTimestamp();
}

function outage(): BroadcastException
{
    return new BroadcastException('Pusher error: connection refused TOP-SECRET-BODY.');
}

/** Throws from the first query that starts with the given SQL. */
function failQueryOnce(string $sql, Throwable $failure): void
{
    $thrown = false;

    DB::listen(function ($query) use ($sql, $failure, &$thrown) {
        if (! $thrown && str_starts_with($query->sql, $sql)) {
            $thrown = true;

            throw $failure;
        }
    });
}

test('permanent errors are told apart from temporary ones', function (Throwable $exception, bool $permanent) {
    expect(QueueFailure::isPermanent($exception))->toBe($permanent);
})->with([
    'type error' => [new TypeError, true],
    'invalid argument' => [new InvalidArgumentException, true],
    'authorization' => [new AuthorizationException, true],
    'missing model' => [new ModelNotFoundException, true],
    'runtime' => [new RuntimeException, false],
    'lost connection' => [new LostConnectionException('gone'), false],
    'broadcast outage' => [new BroadcastException('Pusher error: down.'), false],
    'broadcast wrapping a permanent error' => [new BroadcastException('x', 0, new InvalidArgumentException), true],
    'http 403' => fn () => [new RequestException(new Response(new GuzzleHttp\Psr7\Response(403))), true],
    'http 429' => fn () => [new RequestException(new Response(new GuzzleHttp\Psr7\Response(429))), false],
    'http 503' => fn () => [new RequestException(new Response(new GuzzleHttp\Psr7\Response(503))), false],
]);

describe('NotifyParticipants', function () {
    test('is queued to fail on a timeout instead of being retried past the age limit', function () {
        NotifyParticipants::dispatch($this->conversation, $this->message);

        expect(json_decode(DB::table('jobs')->value('payload'), true))
            ->toMatchArray(['maxTries' => 3, 'backoff' => '2,5', 'failOnTimeout' => true, 'timeout' => 60]);
    });

    test('a permanent error fails on the first attempt', function () {
        $this->broadcaster->script = [new InvalidArgumentException('bad')];
        NotifyParticipants::dispatch($this->conversation, $this->message);

        work();

        expect(queueState())->toBe(['pending' => 0, 'failed' => 1])
            ->and(DB::table('failed_jobs')->value('queue'))->toBe('wc-events');
    });

    test('a temporary error is retried after its backoff and then notifies', function () {
        $this->broadcaster->script = [outage()];
        NotifyParticipants::dispatch($this->conversation, $this->message);

        work();

        expect(queueState())->toBe(['pending' => 1, 'failed' => 0])
            ->and(retryDelay())->toBe(2);

        $this->travel(2)->seconds();
        work();

        expect(queueState())->toBe(['pending' => 0, 'failed' => 0])
            ->and($this->broadcaster->sent)->toHaveCount(1);
    });

    test('the third temporary error fails the job', function () {
        $this->broadcaster->always = outage();
        NotifyParticipants::dispatch($this->conversation, $this->message);

        work();
        $this->travel(2)->seconds();
        work();
        expect(retryDelay())->toBe(5);
        $this->travel(5)->seconds();
        work();

        expect(queueState())->toBe(['pending' => 0, 'failed' => 1])
            ->and($this->broadcaster->calls)->toBe(3);
    });

    test('an error too close to the age limit fails with that error instead of retrying', function () {
        $this->broadcaster->script = [outage()];
        NotifyParticipants::dispatch($this->conversation, $this->message);
        $this->travel(54)->seconds();

        work();

        expect(queueState())->toBe(['pending' => 0, 'failed' => 1])
            ->and(DB::table('failed_jobs')->value('exception'))->toStartWith(BroadcastException::class);
    });

    test('a retry that starts after the age limit is recorded as failed, not dropped', function () {
        Log::spy();
        $this->broadcaster->script = [outage()];
        NotifyParticipants::dispatch($this->conversation, $this->message);
        work();

        $this->travel(120)->seconds();
        work();

        expect(queueState())->toBe(['pending' => 0, 'failed' => 1])
            ->and(DB::table('failed_jobs')->value('exception'))->toContain('notification window')
            ->and($this->broadcaster->sent)->toBe([]);
    });

    test('a first attempt that starts after the age limit is still dropped', function () {
        NotifyParticipants::dispatch($this->conversation, $this->message);
        $this->travel(61)->seconds();

        work();

        expect(queueState())->toBe(['pending' => 0, 'failed' => 0])
            ->and($this->broadcaster->calls)->toBe(0);
    });

    test('a retry does not notify the same participant twice', function () {
        $group = $this->sender->createGroup('Team');
        User::factory(3)->create()->each(fn (User $user) => $group->addParticipant($user));
        $message = $this->sender->sendMessageTo($group, 'hello');
        // The live update of the new members is deferred, so send it before the queue is emptied.
        app(DeferredCallbackCollection::class)->invoke();
        DB::table('jobs')->delete();
        $this->broadcaster->sent = [];
        $this->broadcaster->script = [null, null, outage()];
        NotifyParticipants::dispatch($group, $message);

        work('wc-events');
        expect($this->broadcaster->sent)->toHaveCount(2);

        $this->travel(2)->seconds();
        work('wc-events');

        expect($this->broadcaster->sent)->toHaveCount(3)
            ->and(array_unique($this->broadcaster->sent))->toHaveCount(3)
            ->and(queueState())->toBe(['pending' => 0, 'failed' => 0]);
    });

    test('failed() logs identifiers, never the body or the exception message', function () {
        $entries = [];
        Log::listen(function ($entry) use (&$entries) {
            if ($entry->message === 'Wirechat queued work failed.') {
                $entries[] = $entry->context;
            }
        });
        $this->broadcaster->script = [new InvalidArgumentException('TOP-SECRET-BODY')];
        NotifyParticipants::dispatch($this->conversation, $this->message);

        work();

        expect($entries)->toHaveCount(1)
            ->and($entries[0])->toMatchArray([
                'work' => NotifyParticipants::class,
                'message_id' => $this->message->getKey(),
                'conversation_id' => $this->conversation->getKey(),
                'panel' => 'test',
                'queue' => 'wc-events',
                'attempts' => 1,
                'exception' => InvalidArgumentException::class,
            ])
            ->and(json_encode($entries))->not->toContain('TOP-SECRET-BODY');
    });
});

describe('the other jobs', function () {
    test('DeleteConversationJob fails a permanent error at once and keeps the conversation whole', function () {
        DeleteConversationJob::dispatch($this->conversation);
        failQueryOnce('delete from "wirechat_actions"', new AuthorizationException);
        $this->travel(5)->seconds();

        work();

        expect(queueState())->toBe(['pending' => 0, 'failed' => 1])
            ->and($this->conversation->fresh())->not->toBeNull();
    });

    test('DeleteConversationJob retries a failed cleanup and finishes it', function () {
        // The first attempt removes this file before it fails; the second finds it gone.
        Storage::fake('public');
        Storage::disk('public')->put('attachments/photo.jpg', 'x');
        $this->message->attachment()->create([
            'file_path' => 'attachments/photo.jpg', 'file_name' => 'photo.jpg', 'original_name' => 'photo.jpg',
            'mime_type' => 'image/jpeg', 'url' => 'attachments/photo.jpg',
        ]);
        DeleteConversationJob::dispatch($this->conversation);
        failQueryOnce('delete from "wirechat_actions"', new RuntimeException('deadlock'));
        $this->travel(5)->seconds();

        work();
        expect(queueState())->toBe(['pending' => 1, 'failed' => 0])
            ->and(retryDelay())->toBe(10)
            ->and(Attachment::count())->toBe(1);
        Storage::disk('public')->assertMissing('attachments/photo.jpg');

        $this->travel(10)->seconds();
        work();

        expect(queueState())->toBe(['pending' => 0, 'failed' => 0])
            ->and($this->conversation->fresh())->toBeNull()
            ->and(Message::withoutGlobalScopes()->count())->toBe(0)
            ->and(Attachment::count())->toBe(0);
    });

    test('DeleteExpiredMessagesJob fails permanent errors at once and retries temporary ones', function (Throwable $failure, array $state) {
        DeleteExpiredMessagesJob::dispatch();
        failQueryOnce('select * from "wirechat_conversations"', $failure);

        work();

        expect(queueState())->toBe($state);
    })->with([
        'permanent' => [new TypeError('x'), ['pending' => 0, 'failed' => 1]],
        'temporary' => [new RuntimeException('x'), ['pending' => 1, 'failed' => 0]],
    ]);

    test('BroadcastMessage fails permanent errors at once and retries temporary ones', function (Throwable $failure, array $state) {
        BroadcastMessage::dispatch($this->message);
        Event::listen(MessageCreated::class, fn () => throw $failure);

        work('wc-messages');

        expect(DB::table('failed_jobs')->count())->toBe($state['failed'])
            // The event itself was queued before the listener threw.
            ->and(DB::table('jobs')->count())->toBe($state['pending'] + 1);
    })->with([
        'permanent' => [new TypeError('x'), ['pending' => 0, 'failed' => 1]],
        'temporary' => [new RuntimeException('x'), ['pending' => 1, 'failed' => 0]],
    ]);
});

describe('queued broadcast events', function () {
    test('are retried with backoff on the panel messages queue and then fail', function (string $event) {
        $this->broadcaster->always = outage();
        broadcast(new $event($this->message));
        expect(DB::table('jobs')->value('queue'))->toBe('wc-messages');

        work();
        expect(retryDelay())->toBe(2);
        $this->travel(2)->seconds();
        work();
        expect(retryDelay())->toBe(5);
        $this->travel(5)->seconds();
        work();

        expect(queueState())->toBe(['pending' => 0, 'failed' => 1])
            ->and($this->broadcaster->calls)->toBe(3);
    })->with([MessageCreated::class, MessageUpdated::class, MessageReactionUpdated::class]);
});

test('FailOnException cannot fail a broadcast event early, so the events do not use it', function () {
    // The framework's BroadcastEvent job has no fail(). If this starts failing, the events can.
    expect(method_exists(BroadcastEvent::class, 'fail'))->toBeFalse()
        ->and(method_exists(MessageCreated::class, 'middleware'))->toBeFalse();
});

describe('a queued NewMessageNotification', function () {
    test('fails a permanent error on the first attempt', function () {
        QueuedNewMessageNotification::$failure = new AuthorizationException;
        $this->recipient->notify(new QueuedNewMessageNotification($this->message));

        work();

        expect(queueState())->toBe(['pending' => 0, 'failed' => 1])
            ->and(QueuedNewMessageNotification::$attempts)->toBe(1);
    });

    test('is retried after a temporary error', function () {
        QueuedNewMessageNotification::$failure = new RuntimeException('down');
        $this->recipient->notify(new QueuedNewMessageNotification($this->message));

        work();
        expect(queueState())->toBe(['pending' => 1, 'failed' => 0])
            ->and(retryDelay())->toBe(10);

        QueuedNewMessageNotification::$failure = null;
        $this->travel(10)->seconds();
        work();

        // Delivered to the broadcast channel, which queues its own event.
        expect(QueuedNewMessageNotification::$attempts)->toBe(2)
            ->and(DB::table('failed_jobs')->count())->toBe(0)
            ->and(DB::table('jobs')->value('payload'))->toContain('BroadcastNotificationCreated');
    });

    test('is still sent without a notification job when not queued', function () {
        $this->recipient->notify(new NewMessageNotification($this->message));

        expect(DB::table('jobs')->where('payload', 'like', '%'.class_basename(SendQueuedNotifications::class).'%')->count())->toBe(0);
    });
});

test('on the sync queue the caller gets the same exception and failed() runs once', function ($dispatch) {
    config()->set('queue.default', 'sync');
    // BroadcastMessage and the event it queues each log once.
    $logged = [];
    Log::listen(function ($entry) use (&$logged) {
        if ($entry->message === 'Wirechat queued work failed.') {
            $logged[] = $entry->context['work'];
        }
    });
    $failure = outage();
    $this->broadcaster->always = $failure;

    expect(fn () => $dispatch($this))->toThrow(fn (BroadcastException $e) => expect($e)->toBe($failure));
    expect($logged)->not->toBe([])
        ->and(array_unique($logged))->toBe($logged);
    $logged = [];

    $permanent = new BroadcastException('x', 0, new InvalidArgumentException);
    $this->broadcaster->always = $permanent;

    expect(fn () => $dispatch($this))->toThrow(fn (BroadcastException $e) => expect($e)->toBe($permanent));
    expect($logged)->not->toBe([])
        ->and(array_unique($logged))->toBe($logged);
})->with([
    'NotifyParticipants' => [fn () => function ($test) {
        // Not returned: a PendingDispatch only runs when it is destroyed.
        NotifyParticipants::dispatch($test->conversation, $test->message);
    }],
    'BroadcastMessage' => [fn () => function ($test) {
        // Not returned: a PendingDispatch only runs when it is destroyed.
        BroadcastMessage::dispatch($test->message);
    }],
    'MessageCreated' => [fn () => function ($test) {
        // Not returned: a PendingDispatch only runs when it is destroyed.
        event(new MessageCreated($test->message));
    }],
]);

test('subclasses keep their own tries and their simpler method signatures', function () {
    $job = new class($this->conversation, $this->message) extends NotifyParticipants
    {
        public int $tries = 1;

        public function middleware()
        {
            return [];
        }

        public function failed(?Throwable $exception): void {}
    };

    expect($job->tries)->toBe(1)
        ->and($job->middleware())->toBe([])
        ->and(Event::getListeners(NotifyParticipant::class))->toBe([]);
});
