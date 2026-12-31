<?php

namespace Wirechat\Wirechat\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Enums\ConversationType;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\ClientValues;

/**
 * What a chat needs before anything of it is read: the guards of its window and
 * who is in it. Nothing here writes.
 */
class OpenChat
{
    /** Whether the viewer may view the chat at all, which every read of it asks first. */
    public function mustBeViewable(Model|Authenticatable|null $viewer, Conversation $conversation): void
    {
        abort_unless(Access::viewChat($viewer, $conversation), 403);
    }

    /**
     * A chat that the panel keeps off this viewer's lists, as a closed group, is not
     * read by the endpoints either.
     */
    public function mustBeListed(Panel $panel, Model|Authenticatable|null $viewer, Conversation $conversation): void
    {
        $listed = $panel->applyConversationsQueryModifier(
            Wirechat::conversationModel()->newQuery()->whereKey($conversation->getKey()),
            $viewer instanceof Model ? $viewer : null,
        );

        abort_unless($listed->exists(), 403);
    }

    /** The page to go to for a chat that has just been opened: its own, else the list. */
    public function page(Panel $panel, mixed $conversationId): ?string
    {
        return $this->secretPage($panel, $conversationId, absolute: false)
            ?? $panel->chatRouteIfRegistered($conversationId) ?? $panel->chatsUrl();
    }

    /** The page on which a secret chat is read and written instead, or null for any other chat. */
    public function secretPage(?Panel $panel, mixed $conversationId, bool $absolute = true): ?string
    {
        return $panel?->hasSecretChats() && app(SecretChats::class)->isSecret($conversationId)
            ? route("wirechat.secret.{$panel->getId()}.show", ['conversation' => $conversationId], $absolute)
            : null;
    }

    /**
     * A message of this chat that the viewer can currently see, for an action on it.
     *
     * @param  string  $token  the message's key, encrypted as its row carries it
     */
    public function message(Panel $panel, Model|Authenticatable|null $viewer, Conversation $conversation, string $token): Message
    {
        abort_unless($viewer !== null, 401);
        abort_unless(Access::panel($viewer, $panel), 403);
        abort_unless($viewer->belongsToConversation($conversation), 403);

        $messages = $conversation->messages();
        /** @var Message $message */
        $message = $messages->whereKey(ClientValues::recordKey($token, $messages->getRelated()))->firstOrFail();

        return $message;
    }

    /** Pages and the widget show the PIN screen instead of a chat that is closed. */
    public function mustBeUnlocked(Model|Authenticatable|null $viewer, Conversation $conversation): void
    {
        abort_if(app(ChatLocks::class)->isClosed($conversation->getKey(), $viewer), 423, __('wirechat::chat_lock.is_locked'));
    }

    /**
     * The viewer's side of the chat and, in a private chat or one with oneself,
     * the other side. The people of those chats are loaded onto the conversation.
     *
     * @param  bool  $shipped  read with the shipped classes, so that the two sides can name the senders
     * @return array{participant: Participant|null, receiverParticipant: Participant|null, receiver: mixed, direct: EloquentCollection<int, Participant>|null}
     */
    public function members(Panel $panel, Model|Authenticatable|null $viewer, Conversation $conversation, bool $shipped): array
    {
        if (! in_array($conversation->type, [ConversationType::PRIVATE, ConversationType::SELF])) {
            return [
                'participant' => Wirechat::participantModelClass()::where('conversation_id', $conversation->id)->whereParticipantable($viewer)->first(),
                'receiverParticipant' => null,
                'receiver' => null,
                'direct' => null,
            ];
        }

        $relations = ['participants.participantable'];

        if ($panel->hasMessageRequests()) {
            $relations[] = 'messageRequests.sender';
            $relations[] = 'messageRequests.recipient';
        }

        $conversation->load($relations);
        $direct = $shipped && $conversation::class === Conversation::class
            && Wirechat::participantModelClass() === Participant::class && Wirechat::messageModelClass() === Message::class
            ? $conversation->getRelation('participants')
            : null;
        $participant = $conversation->participant($viewer);
        $receiverParticipant = $conversation->peerParticipant($viewer);

        // If conversation is self then receiver is auth;
        if ($conversation->type == ConversationType::SELF) {
            $receiverParticipant = $participant;
        }

        return [
            'participant' => $participant,
            'receiverParticipant' => $receiverParticipant,
            'receiver' => $conversation->displayPeer($viewer),
            'direct' => $direct,
        ];
    }
}
