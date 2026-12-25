<?php

namespace Wirechat\Wirechat\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\Attributes\WithoutRelations;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\FailOnException;
use Illuminate\Queue\SerializesModels;
use Throwable;
use Wirechat\Wirechat\Jobs\Support\QueueFailure;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Traits\InteractsWithPanel;

#[Tries(3)]
#[Backoff(10, 60)]
class DeleteConversationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    use InteractsWithPanel;

    /**
     * Create a new job instance.
     */
    public function __construct(
        #[WithoutRelations]
        public Conversation $conversation, ?string $panel = null)
    {
        $this->resolvePanel($panel);
        //
        $this->onQueue($this->getPanel()->getEventsQueue());

        $this->delay(now()->addSeconds(5)); // Delay
    }

    public function handle()
    {
        // One transaction: without it a failed cleanup leaves rows that a retry
        // can no longer reach, because the conversation is already gone.
        $this->conversation->getConnection()->transaction(fn () => $this->conversation->delete());
    }

    /**
     * @return list<object>
     */
    public function middleware()
    {
        return [new FailOnException(static fn (Throwable $exception): bool => QueueFailure::isPermanent($exception))];
    }

    /**
     * @return void
     */
    public function failed(?Throwable $exception)
    {
        QueueFailure::log($this, $exception, [
            'conversation_id' => $this->conversation->getKey(),
            'panel' => $this->panel,
            'queue' => $this->queue,
            'attempts' => $this->attempts(),
        ]);
    }
}
