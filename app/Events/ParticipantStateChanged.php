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
 * Somebody joined or left a conversation, their join request changed, a group
 * they are in got another name or photo ("details"), or they set a PIN on a
 * chat ("lock", sent to themselves only). One event serves everybody it
 * happened to in the same way.
 */
class ParticipantStateChanged implements ShouldBroadcast, ShouldDispatchAfterCommit, ShouldRescue
{
    use Dispatchable, InteractsWithSockets;

    /**
     * @param  list<string>  $participants  "{encoded morph type}.{id}" of each recipient
     * @param  list<string>  $changed
     */
    public function __construct(
        public string $panel,
        public array $participants,
        public int|string $conversationId,
        public array $changed,
    ) {}

    public function broadcastQueue(): string
    {
        return app(PanelRegistry::class)->get($this->panel)?->getEventsQueue() ?? 'default';
    }

    public function broadcastOn(): array
    {
        return array_map(
            fn (string $participant) => new PrivateChannel("{$this->panel}.participant.{$participant}"),
            $this->participants,
        );
    }

    public function broadcastWith(): array
    {
        return ['conversation_id' => $this->conversationId, 'changed' => $this->changed];
    }
}
