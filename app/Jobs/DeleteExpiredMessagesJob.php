<?php

namespace Wirechat\Wirechat\Jobs;

use Carbon\Carbon;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\FailOnException;
use Illuminate\Queue\SerializesModels;
use Throwable;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Jobs\Support\QueueFailure;
use Wirechat\Wirechat\Models\Message;

#[Tries(3)]
#[Backoff(60, 300)]
class DeleteExpiredMessagesJob implements ShouldQueue
{
    use Batchable,Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Safely access the created_at property of the message.
     */
    private function getCreatedAt(Message|Model $message): ?Carbon
    {
        return $message->created_at ?? null;
    }

    /**
     * Create a new job instance.
     */
    public function __construct() {}

    public function handle()
    {
        $conversations = Wirechat::conversationModelClass()::disappearing()
            ->lazyById(100);

        foreach ($conversations as $conversation) {

            $messages = $conversation->messages()
                ->withoutGlobalScopes()
                ->expired($conversation->disappearing_started_at, $conversation->disappearing_duration)
                ->with('attachment')
                ->lazyById(100);

            foreach ($messages as $message) {

                $createdAt = $this->getCreatedAt($message);

                if ($createdAt && $createdAt->isFuture()) {
                    continue; // Skip processing this message
                }
                if ($createdAt && $createdAt->diffInSeconds(now()) > $conversation->disappearing_duration) {
                    $message->forceDelete(); // Permanently delete the message
                }
            }
        }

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
            'queue' => $this->queue,
            'attempts' => $this->attempts(),
        ]);
    }
}
