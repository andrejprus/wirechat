<?php

namespace Wirechat\Wirechat\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\InteractsWithQueue;
use Wirechat\Wirechat\Events\Concerns\BroadcastsToConversation;
use Wirechat\Wirechat\Traits\InteractsWithPanel;

/**
 * The messages of a chat that need a reply changed. Only the chat is named; listeners read the marks again.
 */
#[Tries(3)]
#[Backoff(2, 5)]
class ReplyMarksUpdated implements ShouldBroadcast
{
    use BroadcastsToConversation;
    use Dispatchable, InteractsWithQueue, InteractsWithSockets, Queueable;
    use InteractsWithPanel;

    public function __construct(public int|string $conversationId, ?string $panel = null)
    {
        $this->resolvePanel($panel);

        $this->onQueue($this->getPanel()->getMessagesQueue());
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

    private function broadcastConversationId(): int|string
    {
        return $this->conversationId;
    }

    private function failureContext(): array
    {
        return [
            'conversation_id' => $this->conversationId,
        ];
    }
}
