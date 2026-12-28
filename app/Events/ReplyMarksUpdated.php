<?php

namespace Wirechat\Wirechat\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\InteractsWithQueue;
use Throwable;
use Wirechat\Wirechat\Jobs\Support\QueueFailure;
use Wirechat\Wirechat\Traits\InteractsWithPanel;

/**
 * The messages of a chat that need a reply changed. Only the chat is named; listeners read the marks again.
 */
#[Tries(3)]
#[Backoff(2, 5)]
class ReplyMarksUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithQueue, InteractsWithSockets, Queueable;
    use InteractsWithPanel;

    public function __construct(public int|string $conversationId, ?string $panel = null)
    {
        $this->resolvePanel($panel);

        $this->onQueue($this->getPanel()->getMessagesQueue());
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, PrivateChannel>
     */
    #[\Override]
    public function broadcastOn(): array
    {
        $panelId = $this->getPanel()->getId();

        return [new PrivateChannel("{$panelId}.conversation.{$this->conversationId}")];
    }

    /**
     * The name of the queue on which to place the broadcasting job.
     */
    public function broadcastQueue(): string
    {
        return $this->getPanel()->getMessagesQueue();
    }

    /**
     * Get the data to broadcast.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'conversation_id' => $this->conversationId,
        ];
    }

    /**
     * @return void
     */
    public function failed(?Throwable $exception)
    {
        QueueFailure::log($this, $exception, [
            'conversation_id' => $this->conversationId,
            'panel' => $this->panel,
        ]);
    }
}
