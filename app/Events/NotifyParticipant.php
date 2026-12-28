<?php

namespace Wirechat\Wirechat\Events;

use Carbon\Carbon;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Wirechat\Wirechat\Enums\NotificationContent;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Helpers\MorphClassResolver;
use Wirechat\Wirechat\Http\Resources\MessageResource;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\PanelRegistry;
use Wirechat\Wirechat\Queries\UnreadMessages;
use Wirechat\Wirechat\Services\ChatLocks;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Mute;
use Wirechat\Wirechat\Traits\InteractsWithPanel;

class NotifyParticipant implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;
    use InteractsWithPanel;

    public $participantType;

    public $participantId;

    /**
     * Note:
     * - Messages no longer have a direct `conversation_id`. Conversation is
     *   obtained via the participant (convenience accessor on Message).
     * - `sendable` is kept only for backward-compatibility as an attribute
     *   (not an Eloquent relation). We eagerly load the participant and its
     *   participantable (the actual user) instead.
     *
     * @param  Participant|Model  $participant  Participant instance OR a model representing the target participantable
     */
    public function __construct(public Participant|Model $participant, public Message $message, ?string $panel = null)
    {
        if ($participant instanceof Participant) {
            $participant->loadMissing('participantable');

            $this->participantType = $participant->participantable_type;
            $this->participantId = $participant->participantable_id;
        } else {
            $this->participantType = $participant->getMorphClass();
            $this->participantId = $participant->getKey();
        }

        $this->resolvePanel($panel);

        // Eager-load the participant and its participantable (the sender),
        // the message conversation, and the participant's conversation with group.
        // We use loadMissing so we don't override already-loaded relationships.
        $this->message->loadMissing([
            'conversation.group.cover',
            'participant.participantable',
            'participant.conversation.group.cover',
            'attachment',
        ]);

        // For backwards-compatibility, you can still access $message->sendable()
        // (which returns the user attribute). Note: 'sendable' is not a relation
        // and therefore is not passed to loadMissing.
    }

    /**
     * The name of the queue on which to place the broadcasting job.
     */
    public function broadcastQueue(): string
    {
        // Prefer conversation via accessor; fallback to participant->conversation.
        $conversation = $this->message->conversation ?? $this->message->participant?->conversation;

        $isPrivate = $conversation?->isPrivate() ?? false;

        return $isPrivate ? $this->getPanel()->getMessagesQueue() : $this->getPanel()->getEventsQueue();
    }

    public function broadcastWhen(): bool
    {
        return Carbon::parse($this->message->created_at)->gt(now()->subMinute())
            && $this->canNotify();
    }

    public function canNotify(): bool
    {
        $panel = $this->getPanel();

        if (! $panel || $panel->getId() !== $this->panel) {
            return false;
        }

        $conversation = $this->message->conversation()->first();
        $recipient = $this->participant instanceof Participant
            ? $this->participant->participantable()->first()
            : $this->participant->newQuery()->find($this->participant->getKey());

        if (! $conversation instanceof Conversation || ! $recipient instanceof Model) {
            return false;
        }

        $registry = app(PanelRegistry::class);
        $previousPanel = $registry->getCurrent();
        $registry->setCurrent($panel->getId());

        try {
            return method_exists($recipient, 'canAccessWirechatPanel')
                && method_exists($recipient, 'canAccessConversation')
                && $recipient->canAccessWirechatPanel($panel)
                && Access::viewChat($recipient, $conversation);
        } finally {
            $registry->restoreCurrent($previousPanel);
        }
    }

    #[\Override]
    public function broadcastOn(): array
    {
        $encodedType = MorphClassResolver::encode($this->participantType);
        $channels = [];

        $panelId = $this->getPanel()->getId();
        $channels[] = "$panelId.participant.$encodedType.$this->participantId";

        return array_map(fn ($channelName) => new PrivateChannel($channelName), $channels);
    }

    public function broadcastWith(): array
    {
        // Use conversation accessor (via participant) to build the redirect URL.
        $conversation = $this->message->conversation ?? $this->message->participant?->conversation;
        $conversationId = $conversation?->id;
        $isMessageRequest = (bool) ($conversation?->isPrivate() && $conversation->hasActiveMessageRequest());

        // Payloads must not carry a file URL to someone who has not accepted yet.
        $message = $this->message;
        $recipient = $this->participant instanceof Participant
            ? $this->participant->participantable
            : $this->participant;

        if ($conversation?->hidesAttachmentsFrom($recipient, $this->getPanel())) {
            $message = (clone $this->message)->unsetRelation('attachment');
        }

        // What the recipient does not want on the screen does not leave the server.
        $content = $this->contentFor($recipient);
        if (! $content->showsText()) {
            $message = (clone $message)->unsetRelation('attachment');
        }
        $resource = (new MessageResource($message))->for($recipient);
        if (! $content->showsText()) {
            $resource->withoutBody();
        }
        $connection = config('broadcasting.default');
        if (config("broadcasting.connections.{$connection}.driver") === 'reverb') {
            $server = config('reverb.default', 'reverb');
            $resource->asReverbPreview((int) config("reverb.servers.{$server}.max_request_size", 10_000));
        }

        return [
            'message' => $content->isAnonymous() ? [
                'id' => $message->getKey(),
                'conversation_id' => $conversationId,
                'body' => null,
                'conversation' => ['id' => $conversationId, 'type' => $conversation?->type],
            ] : $resource,
            'redirect_url' => $conversationId !== null
                ? $this->getPanel()->chatUrl($conversationId)
                : null,
            'is_request' => $isMessageRequest,
            'notification' => $this->notificationPreferences($conversation),
        ];
    }

    /** A chat with a PIN is announced as a new message and no more. */
    private function contentFor(Model $recipient): NotificationContent
    {
        $content = Wirechat::settings($recipient)->notificationContent();
        $conversation = $this->message->conversation ?? $this->message->participant?->conversation;

        return $content !== NotificationContent::HIDDEN && app(ChatLocks::class)->has($conversation?->getKey(), $recipient)
            ? NotificationContent::GENERIC
            : $content;
    }

    /**
     * @return array{enabled: bool, show_preview: bool, sound: bool, conversation_name: string|null, conversation_avatar_url: string|null, content: string, count: int|null}
     */
    protected function notificationPreferences($conversation): array
    {
        $conversation?->loadMissing('group.cover');

        $recipient = $this->participant instanceof Participant
            ? $this->participant->participantable
            : $this->participant;

        $settings = Wirechat::settings($recipient);
        $content = $this->contentFor($recipient);
        $named = $conversation?->isGroup() && ! $content->isAnonymous();
        $conversationNotificationsEnabled = $conversation?->isGroup()
            ? $settings->group_message_notifications_enabled
            : $settings->direct_message_notifications_enabled;

        return [
            // "X pinned a message" only updates the list: there is nothing to show.
            'enabled' => $settings->notifications_enabled && $conversationNotificationsEnabled && ! isset($this->message->meta['service'])
                && ! ($this->participant instanceof Participant && Mute::silences($this->participant, $this->message)),
            'show_preview' => $content->showsText(),
            'sound' => $settings->sound_enabled,
            'conversation_name' => $named
                ? ($conversation->group?->name ?: __('wirechat::chat.group.invite_link.page.labels.group_fallback'))
                : null,
            'conversation_avatar_url' => $named
                ? $conversation->group?->cover_url
                : null,
            'content' => $content->value,
            'count' => $content === NotificationContent::COUNT
                ? (new UnreadMessages($recipient))->forTotal()->count()
                : null,
        ];
    }
}
