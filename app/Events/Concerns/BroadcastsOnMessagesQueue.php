<?php

namespace Wirechat\Wirechat\Events\Concerns;

/**
 * An event of a message, sent on the panel's messages queue.
 */
trait BroadcastsOnMessagesQueue
{
    /**
     * The name of the queue on which to place the broadcasting job.
     */
    public function broadcastQueue(): string
    {
        return $this->getPanel()->getMessagesQueue();
    }
}
