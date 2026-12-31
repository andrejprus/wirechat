<?php

namespace Wirechat\Wirechat\Ui\Presenters;

use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Events\MessageCreated;
use Wirechat\Wirechat\Events\MessageDeleted;
use Wirechat\Wirechat\Events\MessageReactionUpdated;
use Wirechat\Wirechat\Events\MessageRequestUpdated;
use Wirechat\Wirechat\Events\MessageUpdated;
use Wirechat\Wirechat\Events\PinsUpdated;
use Wirechat\Wirechat\Events\ReplyMarksUpdated;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Support\ParticipantChannel;

/**
 * What an open chat listens to, on either of its screens: the events of its own
 * channel and of the viewer's, and the parts that somebody else can change.
 */
class ChatLivePresenter
{
    public function __construct(private readonly LiveUpdatesPresenter $updates) {}

    /**
     * What the chat shows that is named on the live channels. What the viewer
     * deleted for themselves elsewhere arrives on their own channel.
     *
     * @return array{conversation?: list<string>, participant: list<string>}
     */
    public function scopes(Panel $panel, Conversation $conversation, bool $reviewsJoinRequests): array
    {
        if (! $conversation->isGroup()) {
            return ['participant' => [
                // The other person's status comes there too.
                ...($panel->hasStatuses() ? ['details'] : []),
                // In a chat with oneself nobody else announces a message.
                ...($conversation->isSelf() ? ['own-message'] : []),
                'own-hidden',
            ]];
        }

        return [
            'conversation' => ['info', 'members', 'permissions', 'deleted', ...($reviewsJoinRequests ? ['join-requests'] : [])],
            'participant' => ['own-hidden'],
        ];
    }

    /**
     * The events of the chat's channel that change what is shown.
     *
     * @return list<class-string>
     */
    public function conversationEvents(Panel $panel): array
    {
        return [
            MessageDeleted::class,
            MessageCreated::class,
            ...($panel->hasEditMessageAction() ? [MessageUpdated::class] : []),
            ...($panel->hasMessageReactions() ? [MessageReactionUpdated::class] : []),
            ...($panel->hasMessagePinning() ? [PinsUpdated::class] : []),
            ...($panel->hasReplyMarks() ? [ReplyMarksUpdated::class] : []),
        ];
    }

    /**
     * Those of the viewer's own channel.
     *
     * @return list<class-string>
     */
    public function participantEvents(Panel $panel): array
    {
        return $panel->hasMessageRequests() ? [MessageRequestUpdated::class] : [];
    }

    /**
     * What the Vue chat subscribes to. It reads the window again for every one of them.
     *
     * @return array{follow: array<string, mixed>|null, channels: list<array{name: string, events: list<string>}>}
     */
    public function present(Panel $panel, Model $viewer, Conversation $conversation, bool $reviewsJoinRequests): array
    {
        $channels = [];

        if ($panel->hasBroadcasting()) {
            $listens = [
                "{$panel->getId()}.conversation.{$conversation->getKey()}" => $this->conversationEvents($panel),
                ParticipantChannel::for($panel->getId(), $viewer) => $this->participantEvents($panel),
            ];

            foreach ($listens as $name => $events) {
                if ($events !== []) {
                    $channels[] = ['name' => $name, 'events' => array_map(static fn (string $event): string => '.'.$event, $events)];
                }
            }
        }

        return [
            // The chat reads after a reconnect by itself, so the follower does not.
            'follow' => $this->updates->present(
                $panel, $viewer, $this->scopes($panel, $conversation, $reviewsJoinRequests), $conversation->getKey(), reconnect: false,
            ),
            'channels' => $channels,
        ];
    }
}
