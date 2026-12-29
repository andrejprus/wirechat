<?php

namespace Wirechat\Wirechat\Events\Concerns;

use Illuminate\Broadcasting\PrivateChannel;
use Throwable;
use Wirechat\Wirechat\Jobs\Support\QueueFailure;

/**
 * An event on the channel of one conversation, sent on the panel's messages
 * queue. A queued one that fails is logged with ids only.
 */
trait BroadcastsToConversation
{
    use BroadcastsOnMessagesQueue;

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, PrivateChannel>
     */
    #[\Override]
    public function broadcastOn(): array
    {
        $panelId = $this->getPanel()->getId();

        return [new PrivateChannel("{$panelId}.conversation.{$this->broadcastConversationId()}")];
    }

    /**
     * @return void
     */
    public function failed(?Throwable $exception)
    {
        QueueFailure::log($this, $exception, [
            ...$this->failureContext(),
            'panel' => $this->panel,
        ]);
    }

    abstract private function broadcastConversationId(): int|string|null;

    /**
     * The ids that name what could not be sent.
     *
     * @return array<string, mixed>
     */
    abstract private function failureContext(): array;
}
