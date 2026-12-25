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
use Illuminate\Queue\SerializesModels;
use Throwable;
use Wirechat\Wirechat\Jobs\Support\QueueFailure;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Traits\InteractsWithPanel;

/**
 * The reactions on a message changed. Only ids are broadcast; listeners reload the message.
 */
#[Tries(3)]
#[Backoff(2, 5)]
class MessageReactionUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithQueue, InteractsWithSockets, Queueable, SerializesModels;
    use InteractsWithPanel;

    public $message;

    public function __construct(Message $message, ?string $panel = null)
    {
        $this->message = $message->withoutRelations();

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

        return [new PrivateChannel("{$panelId}.conversation.{$this->message->conversation_id}")];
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
            'message' => [
                'id' => $this->message->id,
                'conversation_id' => $this->message->conversation_id,
            ],
        ];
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
        ]);
    }
}
