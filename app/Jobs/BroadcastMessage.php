<?php

namespace Wirechat\Wirechat\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\FailOnException;
use Illuminate\Queue\SerializesModels;
use RuntimeException;
use Throwable;
use Wirechat\Wirechat\Events\MessageCreated;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Jobs\Support\QueueFailure;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Traits\InteractsWithPanel;

#[Tries(3)]
#[Backoff(5, 15)]
class BroadcastMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    use InteractsWithPanel;

    /**
     * Create a new job instance.
     */
    protected $auth;

    protected $messagesTable;

    protected $participantsTable;

    public function __construct(public Message $message, ?string $panel = null)
    {
        $this->resolvePanel($panel);
        //
        $this->onQueue($this->getPanel()->getMessagesQueue());
        $this->auth = auth()->user();

        // Get table
        $this->messagesTable = Wirechat::messageModelTable();
        $this->participantsTable = Wirechat::participantModelTable();
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // MessageCreated drops old messages silently, so a late retry is a failed job.
        if ($this->attempts() > 1 && $this->message->created_at->diffInSeconds(now()) >= QueueFailure::WINDOW) {
            $this->fail(new RuntimeException('Message not broadcast: the retry started after the broadcast window.'));

            return;
        }

        // Broadcast to the conversation channel for all participants
        event(new MessageCreated($this->message, $this->getPanel()->getId()));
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
            'conversation_id' => $this->message->conversation_id,
            'panel' => $this->panel,
            'queue' => $this->queue,
            'attempts' => $this->attempts(),
        ]);
    }
}
