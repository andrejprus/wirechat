<?php

namespace Wirechat\Wirechat\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Wirechat\Wirechat\Enums\MessageRequestStatus;
use Wirechat\Wirechat\Helpers\MorphClassResolver;
use Wirechat\Wirechat\Traits\InteractsWithPanel;

class MessageRequestUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;
    use InteractsWithPanel;

    public string $participantType;

    public int|string $participantId;

    public MessageRequestStatus $requestStatus;

    public function __construct(
        public Model $participantable,
        public int|string $conversationId,
        MessageRequestStatus|string $status,
        ?string $panel = null,
        public ?Model $decidedBy = null
    ) {
        $this->participantType = $participantable->getMorphClass();
        $this->participantId = $participantable->getKey();
        $this->requestStatus = $status instanceof MessageRequestStatus ? $status : MessageRequestStatus::from($status);

        $this->resolvePanel($panel);
    }

    public function broadcastQueue(): string
    {
        return $this->getPanel()->getEventsQueue();
    }

    #[\Override]
    public function broadcastOn(): array
    {
        $panelId = $this->getPanel()->getId();

        // Whoever decided the request is told too, for their other devices.
        return array_map(
            static fn (Model $model): PrivateChannel => new PrivateChannel(
                "{$panelId}.participant.".MorphClassResolver::encode($model->getMorphClass()).".{$model->getKey()}"
            ),
            array_filter([$this->participantable, $this->decidedBy]),
        );
    }

    public function broadcastWith(): array
    {
        return [
            'conversation_id' => $this->conversationId,
            'status' => $this->requestStatus->value,
            'redirect_url' => $this->requestStatus === MessageRequestStatus::ACCEPTED
                ? $this->getPanel()->chatUrl($this->conversationId)
                : $this->getPanel()->chatsUrl(),
        ];
    }
}
