<?php

namespace Wirechat\Wirechat\Jobs;

use Illuminate\Broadcasting\Broadcasters\PusherBroadcaster;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\FailOnTimeout;
use Illuminate\Queue\Attributes\WithoutRelations;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\FailOnException;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;
use Wirechat\Wirechat\Events\NotifyParticipant;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Jobs\Support\QueueFailure;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Traits\InteractsWithPanel;

/**
 * A temporary error is retried only while the message is young enough to be announced.
 */
#[Backoff(2, 5)]
#[FailOnTimeout]
class NotifyParticipants implements ShouldQueue
{
    use Batchable,Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    use InteractsWithPanel;

    /**
     * Set a maximum time limit of 60 seconds for the job.
     * Because we don't want users getting old notifications
     */
    public int $timeout = 60;

    public int $retry_after = 65;

    public int $tries = 3;

    protected $auth;

    protected $messagesTable;

    protected $participantsTable;

    public function __construct(

        public Conversation $conversation,
        #[WithoutRelations]
        public Message $message,
        ?string $panel = null
    ) {
        $this->resolvePanel($panel);
        $this->onQueue($this->getPanel()->getEventsQueue());
        $this->auth = $message->sendable;

        // Get table
        $this->participantsTable = Wirechat::participantModelTable();
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // On a queue that runs inside the sender's request, this would only hold them up.
        if ($this->unheard()) {
            return;
        }

        // Check if the message is too old
        // Carbon 3 signs the difference, so the older date has to be the caller.
        $messageAgeInSeconds = $this->message->created_at->diffInSeconds(now());

        // A retry that starts too late is a failed job, not one to drop.
        if ($this->attempts() > 1 && $messageAgeInSeconds >= QueueFailure::WINDOW) {
            $this->fail(new RuntimeException('Participants not notified: the retry started after the notification window.'));

            return;
        }

        // delete the job if it is greater then 60 seconds
        if ($messageAgeInSeconds > QueueFailure::WINDOW) {
            // Delete the job and stop further processing
            $this->delete();
            Log::error('Participants not notified : Job older than '.(int) $messageAgeInSeconds.'seconds');

            return;
        }

        // Participants an earlier attempt of this job already reached.
        $delivered = $this->attempts() > 1 ? $this->deliveredParticipants() : [];

        /**
         * Fetch participants, ordered by `last_active_at` in descending order,
         * so that the most recently active participants are notified first. */
        try {
            Wirechat::participantModelClass()::where('conversation_id', $this->conversation->id)
                ->withoutParticipantable($this->auth)
                ->latest('last_active_at') // Prioritize active participants
                ->orderBy(Wirechat::participantModel()->getQualifiedKeyName())
                ->chunk(50, function ($participants) use (&$delivered) {
                    $remaining = $participants->reject(fn ($participant) => isset($delivered[$participant->getKey()]));
                    $remaining->loadMissing('participantable');
                    // Asked again for each chunk, as people come and go while a large group is sent to.
                    $occupied = $remaining->isEmpty() ? null : $this->occupiedChannels();

                    foreach ($remaining as $participant) {
                        $event = new NotifyParticipant($participant, $this->message, $this->getPanel()->getId());

                        // Nobody would receive it, so nothing is checked or built for them.
                        if ($occupied !== null && ! isset($occupied[(string) $event->broadcastOn()[0]])) {
                            continue;
                        }

                        if ($event->canNotify()) {
                            broadcast($event);
                            $delivered[$participant->getKey()] = true;
                        }
                    }
                });
        } catch (Throwable $exception) {
            $this->rememberDelivered($delivered);

            throw $exception;
        }
    }

    /**
     * Nothing is broadcast and nothing listens for the event, so no member can
     * hear of the message this way: open pages ask for it themselves.
     */
    private function unheard(): bool
    {
        $connection = config('broadcasting.default');

        return ($connection === null || $connection === 'null'
            || config("broadcasting.connections.{$connection}.driver") === 'null')
            && Event::getListeners(NotifyParticipant::class) === [];
    }

    /**
     * The participant channels that someone is connected to, keyed by name, or
     * null when every member has to be sent to: only Reverb and Pusher can
     * tell, and a listener of the event wants those who are away too.
     *
     * @return ?array<array-key, mixed>
     */
    private function occupiedChannels(): ?array
    {
        $connection = config('broadcasting.default');

        if (! in_array(config("broadcasting.connections.{$connection}.driver"), ['reverb', 'pusher'], true)
            || Event::getListeners(NotifyParticipant::class) !== []) {
            return null;
        }

        // Without an answer, everyone is sent to.
        return rescue(function (): ?array {
            $broadcaster = Broadcast::connection();

            return $broadcaster instanceof PusherBroadcaster
                ? $broadcaster->getPusher()->getChannels(['filter_by_prefix' => 'private-'.$this->getPanel()->getId().'.participant.'])->channels ?? null
                : null;
        }, null, false);
    }

    /**
     * @return list<object>
     */
    public function middleware()
    {
        return [new FailOnException(
            static fn (Throwable $exception, self $job): bool => QueueFailure::failsNow($exception, $job, $job->message->created_at)
        )];
    }

    /**
     * @return void
     */
    public function failed(?Throwable $exception)
    {
        QueueFailure::log($this, $exception, [
            'message_id' => $this->message->getKey(),
            'conversation_id' => $this->conversation->getKey(),
            'panel' => $this->panel,
            'queue' => $this->queue,
            'attempts' => $this->attempts(),
        ]);
    }

    /**
     * @return array<int|string, true>
     */
    private function deliveredParticipants(): array
    {
        return rescue(fn (): array => (array) Cache::get($this->deliveredKey(), []), [], false);
    }

    /**
     * @param  array<int|string, true>  $delivered
     */
    private function rememberDelivered(array $delivered): void
    {
        // A cache that is down must not hide the original exception.
        if ($this->job !== null && $delivered !== []) {
            rescue(fn () => Cache::put($this->deliveredKey(), $delivered, QueueFailure::WINDOW * 2), report: false);
        }
    }

    private function deliveredKey(): string
    {
        return 'wirechat:notified:'.$this->job?->uuid();
    }
}
