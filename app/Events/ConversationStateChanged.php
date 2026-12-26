<?php

namespace Wirechat\Wirechat\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Wirechat\Wirechat\PanelRegistry;

/**
 * Something about a conversation changed: its details, members, permissions,
 * join requests or invite links. The payload names what, never how, so every
 * viewer renders it again with their own permissions.
 */
class ConversationStateChanged implements ShouldBroadcast, ShouldDispatchAfterCommit, ShouldRescue
{
    use Dispatchable, InteractsWithSockets;

    /**
     * @param  list<string>  $changed
     */
    public function __construct(
        public string $panel,
        public int|string $conversationId,
        public array $changed,
    ) {}

    public function broadcastQueue(): string
    {
        return app(PanelRegistry::class)->get($this->panel)?->getEventsQueue() ?? 'default';
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel("{$this->panel}.conversation.{$this->conversationId}")];
    }

    public function broadcastWith(): array
    {
        return ['conversation_id' => $this->conversationId, 'changed' => $this->changed];
    }
}
