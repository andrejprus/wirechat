<?php

namespace Wirechat\Wirechat\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Throwable;
use Wirechat\Wirechat\Enums\ConversationType;
use Wirechat\Wirechat\Enums\MessageRequestStatus;
use Wirechat\Wirechat\Enums\ParticipantRole;
use Wirechat\Wirechat\Enums\PrivacySetting;
use Wirechat\Wirechat\Events\MessageCreated;
use Wirechat\Wirechat\Events\MessageRequestUpdated;
use Wirechat\Wirechat\Events\NotifyParticipant;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Jobs\NotifyParticipants;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Models\Setting;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelRegistry;
use Wirechat\Wirechat\Queries\ConversationPair;
use Wirechat\Wirechat\Services\Privacy;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\MessageDelivery;
use Wirechat\Wirechat\Support\WriteTransaction;

/**
 * @property-read string|null $cover_url
 * @property-read string|null $display_name
 * @property-read string|null $profile_url
 * @property-read string|null $wirechat_avatar_url
 * @property-read string|null $wirechat_name
 * @property-read string|null $wirechat_profile_url
 * @property-read string|null $wirechat_subtitle
 *
 * @method string displayName()
 */
trait InteractsWithWirechat
{
    use InteractsWithPanel;

    /**
     * Establishes a relationship between the user and conversations.
     *
     * @return MorphToMany<Conversation, $this>
     */
    public function conversations()
    {
        return $this->morphToMany(
            Wirechat::conversationModelClass(), // The related model
            'participantable',   // The polymorphic field (participantable_id & participantable_type)
            Wirechat::participantModelTable(), // The participants table
            'participantable_id', // The foreign key on the participants table for the User model
            'conversation_id'     // The foreign key for the Conversation model
        )->withPivot('conversation_id'); // Optionally load conversation_id from the pivot table
    }

    /**
     * @return MorphOne<Setting, $this>
     */
    public function wirechatSettings(): MorphOne
    {
        return $this->morphOne(Wirechat::settingModelClass(), 'owner');
    }

    /**
     * Creates a private conversation with another participant and adds participants.
     *
     * @param  Model  $peer  The participant to create a conversation with
     * @param  string|null  $message  The initial message (optional)
     */
    public function createConversationWith(Model $peer, ?string $message = null): ?Conversation
    {
        abort_unless(Access::createChats($this), 403, __('wirechat::errors.cannot_create_chats'));
        abort_unless($this->canSendMessageTo($peer), 403, __('wirechat::errors.cannot_message_user'));

        $authType = $this->getMorphClass();
        $authId = (string) $this->getKey();

        $peerType = $peer->getMorphClass();
        $peerId = (string) $peer->getKey();

        $isSelf = ($authId === $peerId) && ($authType === $peerType);

        abort_if($isSelf && ! Access::selfMessaging(), 403, __('wirechat::errors.cannot_message_yourself'));

        $conversationType = $isSelf ? ConversationType::SELF : ConversationType::PRIVATE;

        return WriteTransaction::run(Wirechat::conversationModel(), function () use ($conversationType, $isSelf, $authType, $authId, $peer, $peerType, $peerId, $message) {
            $existing = $isSelf
                ? $this->findExistingSelfConversation($authType, $authId)
                : $this->findExistingPrivateConversationForPair($authType, $authId, $peerType, $peerId);

            if ($existing) {
                return $isSelf ? $existing : $this->reusePrivateConversation($existing);
            }

            // "Who can send me messages" covers new chats; existing ones go on.
            abort_unless($isSelf || app(Privacy::class)->allows($peer, $this, PrivacySetting::MESSAGES), 403, __('wirechat::errors.cannot_message_user'));

            // A panel without requests must not be a way around a dismissal.
            if (! $isSelf && $this->isCoolingDownFromMessageRequest($peer)) {
                return null;
            }

            $conversation = Wirechat::conversationModel();
            $conversation->type = $conversationType;
            $conversation->save();

            // ensure/insert participants (idempotent)
            $authParticipant = Wirechat::participantModelClass()::firstOrCreate(
                [
                    'conversation_id' => $conversation->getKey(),
                    'participantable_type' => $authType,
                    'participantable_id' => $authId,
                ],
                ['role' => ParticipantRole::OWNER]
            );

            if (! $isSelf) {
                Wirechat::participantModelClass()::firstOrCreate(
                    [
                        'conversation_id' => $conversation->getKey(),
                        'participantable_type' => $peerType,
                        'participantable_id' => $peerId,
                    ],
                    ['role' => ParticipantRole::OWNER]
                );
            }

            if (! empty($message)) {
                Wirechat::messageModelClass()::create([
                    'participant_id' => $authParticipant->getKey(),   // sender = auth participant
                    'conversation_id' => $conversation->getKey(),      // keep denormalized for speed
                    'body' => $message,
                ]);
            }

            return $conversation;
        });
    }

    /**
     * Creates or reuses a private conversation that begins as a message request.
     *
     * When the opposite-direction request already exists and is still pending,
     * that request is accepted immediately so only one active request can exist
     * for the pair at a time.
     */
    public function sendMessageRequestTo(Model $peer): ?Conversation
    {
        abort_unless(Access::createChats($this), 403, __('wirechat::errors.cannot_create_chats'));
        abort_unless($this->canSendMessageTo($peer), 403, __('wirechat::errors.cannot_message_user'));

        $authType = $this->getMorphClass();
        $authId = (string) $this->getKey();

        $peerType = $peer->getMorphClass();
        $peerId = (string) $peer->getKey();

        $isSelf = ($authId === $peerId) && ($authType === $peerType);

        if ($isSelf) {
            return $this->createConversationWith($peer);
        }

        return WriteTransaction::run(Wirechat::conversationModel(), function () use ($authType, $authId, $peerType, $peerId, $peer) {
            $existing = $this->findExistingPrivateConversationForPair($authType, $authId, $peerType, $peerId);

            if ($existing) {
                return $this->reusePrivateConversation($existing);
            }

            abort_unless(app(Privacy::class)->allows($peer, $this, PrivacySetting::MESSAGES), 403, __('wirechat::errors.cannot_message_user'));

            if ($this->isCoolingDownFromMessageRequest($peer)) {
                return null;
            }

            $conversation = Wirechat::conversationModel();
            $conversation->type = ConversationType::PRIVATE;
            $conversation->save();

            Wirechat::participantModelClass()::firstOrCreate(
                [
                    'conversation_id' => $conversation->getKey(),
                    'participantable_type' => $authType,
                    'participantable_id' => $authId,
                ],
                ['role' => ParticipantRole::OWNER]
            );

            $conversation->createMessageRequestFor($peer, $this);
            MessageDelivery::requestAfterCommit($conversation, fn () => $this->dispatchMessageRequestRealtimeUpdate($peer, $conversation, MessageRequestStatus::PENDING));

            return $conversation;
        });
    }

    /**
     * Whether the peer dismissed a request from this user too recently for a
     * new one. It does not stop the peer from writing first.
     */
    private function isCoolingDownFromMessageRequest(Model $peer): bool
    {
        // The client picks the panel, so the longest wait of any panel with requests applies.
        $days = max([0, ...array_map(
            fn (Panel $panel): int => $panel->hasMessageRequests() ? $panel->getMessageRequestCooldownDays() : 0,
            array_values(app(PanelRegistry::class)->all()),
        )]);

        if ($days === 0) {
            return false;
        }

        return Wirechat::messageRequestModelClass()::query()
            ->dismissed()
            ->whereSender($this)
            ->whereRecipient($peer)
            ->reviewedSince(now()->subDays($days))
            ->exists();
    }

    private function reusePrivateConversation(Conversation $conversation): ?Conversation
    {
        $incomingRequest = $conversation->pendingMessageRequestFor($this);
        if (! $incomingRequest) {
            return $conversation;
        }

        $sender = $incomingRequest->sender;
        $conversation->acceptMessageRequestFor($this, $this);
        $conversation->touch();
        MessageDelivery::requestAfterCommit($conversation, fn () => $this->dispatchMessageRequestRealtimeUpdate($sender, $conversation, MessageRequestStatus::ACCEPTED, $this));

        return $conversation->fresh();
    }

    private function findExistingSelfConversation(string $authType, string $authId): ?Conversation
    {
        return ConversationPair::existingSelf($authType, $authId);
    }

    protected function findExistingPrivateConversationForPair(
        string $authType,
        string $authId,
        string $peerType,
        string $peerId
    ): ?Conversation {
        return ConversationPair::existingPrivate($authType, $authId, $peerType, $peerId);
    }

    protected function dispatchMessageRequestRealtimeUpdate(
        ?Model $participantable,
        Conversation $conversation,
        MessageRequestStatus $status,
        ?Model $decidedBy = null
    ): void {
        if (! $participantable) {
            return;
        }

        $panelId = Wirechat::currentPanel()?->getId();

        if (! $panelId) {
            try {
                $panelId = Wirechat::getDefaultPanel()?->getId();
            } catch (Throwable) {
                return;
            }
        }

        event(new MessageRequestUpdated($participantable, $conversation->getKey(), $status, $panelId, $decidedBy));
    }

    /**
     * Room configuration
     */

    /**
     * Create group
     */
    public function createGroup(string $name, ?string $description = null, ?UploadedFile $photo = null, Panel|string|null $panel = null): Conversation
    {

        // abort if is not allowed to create new groups
        abort_unless(Access::createGroups($this), 403, __('wirechat::errors.cannot_create_groups'));

        $conversation = Wirechat::conversationModel();

        return $conversation->getConnection()->transaction(function () use ($conversation, $name, $description, $photo) {
            $conversation->type = ConversationType::GROUP;
            $conversation->save();
            $group = $conversation->group()->create([
                'name' => $name,
                'description' => $description,
            ]);

            if ($photo) {
                $group->storeCoverPhoto($photo);
            }

            Wirechat::participantModelClass()::create([
                'conversation_id' => $conversation->getKey(),
                'participantable_id' => $this->getKey(),
                'participantable_type' => $this->getMorphClass(),
                'role' => ParticipantRole::OWNER,
            ]);

            return $conversation;
        });
    }

    /**
     * Exit a chat:group|channel by marking the user's participant record as exited.
     */
    public function exitConversation(Conversation $conversation): bool
    {

        // get participant
        $participant = $conversation->participant($this);

        return $participant ? $participant->exitConversation() : false;
    }

    /**
     * Creates a conversation if one doesn't already exist with the recipient model,
     * or uses an existing conversation directly, and sends the attached message.
     * Works with both private and group conversations in a polymorphic manner.
     *
     * @param  Model  $model  - The recipient model or conversation instance
     * @param  string  $message  - The message content to send
     * @param  bool  $broadcast  - Whether to broadcast the message and notify participants
     * @return Message|null
     */
    public function sendMessageTo(Model $model, string $message, bool $broadcast = false)
    {
        // Check if the recipient is a model (polymorphic) and not a conversation
        if (! $model instanceof Conversation) {
            // Ensure the model has the required trait
            if (
                ! in_array(InteractsWithWirechat::class, class_uses($model)) &&
                ! in_array(Chatable::class, class_uses($model))
            ) {
                abort(403, 'The model must use `InteractsWithWirechat` trait and must implement WirechatUser');
            }

            // Deprecation notice if Chatable is still in use
            if (in_array(Chatable::class, class_uses($model))) {
                trigger_error(
                    'The `Chatable` trait is deprecated. Please use `InteractsWithWirechat` instead.',
                    E_USER_DEPRECATED
                );
            }

            // Create or get a private conversation with the recipient
            $conversation = $this->createConversationWith($model);
        } else {
            // If it's a Conversation, use it directly
            $conversation = $model;

            // Optionally, check that the current model is part of the conversation
            if (! $this->belongsToConversation($conversation)) {
                abort(403, __('wirechat::errors.no_conversation_access')); // Exit if not a participant
            }
        }

        abort_if($conversation && Access::closedSelfChat($conversation), 403, __('wirechat::errors.cannot_message_yourself'));

        // Proceed to create the message if a valid conversation is found or created
        if ($conversation) {
            // get auth participant
            $participant = $conversation->participant($this);

            $createdMessage = Wirechat::messageModelClass()::create([
                'conversation_id' => $conversation->id,
                'participant_id' => $participant->getKey(),
                'body' => $message,
            ]);

            // update auth participant last active
            $participant->update(['last_active_at' => now()]);

            // Update the conversation timestamp
            $conversation->updated_at = now();
            $conversation->save();

            if ($broadcast) {
                MessageDelivery::afterCommit($createdMessage, fn () => $this->broadcastSentMessage($conversation, $createdMessage));
            }

            return $createdMessage;
        }

        return null;
    }

    protected function broadcastSentMessage(Conversation $conversation, Message $message): void
    {
        if ($conversation->isSelf()) {
            return;
        }

        $panelId = app(PanelRegistry::class)->getCurrent()?->getId();

        try {
            broadcast(new MessageCreated($message, $panelId))->toOthers();

            if ($conversation->isPrivate() && $conversation->hasActiveMessageRequest()) {
                $messageRequest = $conversation->pendingMessageRequests()->first();
                $recipient = $messageRequest?->recipient;

                if ($recipient) {
                    broadcast(new NotifyParticipant($recipient, $message, $panelId));
                }

                return;
            }

            NotifyParticipants::dispatch($conversation, $message, $panelId);
        } catch (Throwable $failure) {
            MessageDelivery::reportFailure(MessageCreated::class, $failure);
        }
    }

    /**
     * Determine if this user can send a message or message request to the given recipient.
     * Returns true by default. Override in your User model to enforce blocking,
     * friendship requirements, or any other custom rule.
     *
     * Example:
     *   public function canSendMessageTo(Model $recipient): bool
     *   {
     *       return ! $recipient->hasBlocked($this) && ! $this->hasBlocked($recipient);
     *   }
     */
    public function canSendMessageTo(Model $recipient): bool
    {
        return ! app(Privacy::class)->blocked($this, $recipient);
    }

    public function canAccessConversation(Conversation $conversation): bool
    {
        $panel = app(PanelRegistry::class)->getCurrent();

        if ($panel && ! $panel->hasMessageRequests() && ! $this->belongsToConversation($conversation)) {
            return false;
        }

        return $conversation->canBeAccessedBy($this);
    }

    /**
     * Accessor returns the URL for the user's cover image (used as an avatar).
     * Customize this based on your avatar field.
     *
     * @deprecated since 0.3.0 — use {@see getWirechatAvatarUrlAttribute()} instead.
     */
    public function getCoverUrlAttribute(): ?string
    {
        return null;  // Adjust 'avatar_url' to your field
    }

    /**
     * Accessor returns the URL for the user's profile page.
     * Customize this based on your routing or profile setup.
     *
     * @deprecated since 0.3.0 — use {@see getWirechatProfileUrlAttribute()} instead.
     */
    public function getProfileUrlAttribute(): ?string
    {
        return null;  // Adjust 'profile' route as needed
    }

    /**
     * Accessor returns the display name for the user.
     * Customize this based on your display name field.
     *
     * @deprecated since 0.3.0 — use {@see getWirechatNameAttribute()} instead.
     */
    public function getDisplayNameAttribute(): ?string
    {
        return $this->name ?? 'user';  // Adjust 'name' field if needed
    }

    /**
     * Get Wirechat name
     */
    public function getWirechatNameAttribute(): ?string
    {
        // fallback to old `display_name` for backward compatibility
        return $this->wirechat_name ?? ($this->display_name);
    }

    /**
     * A unique nickname, without "@". Mentions read "@nickname" and tell apart
     * people of the same name; without one they use the name. Override it.
     */
    public function getWirechatUsernameAttribute(): ?string
    {
        return $this->attributes['wirechat_username'] ?? null;
    }

    /**
     * Relations to load along with many accounts before their Wirechat accessors are read.
     *
     * @return list<string>
     */
    public static function wirechatIdentityRelations(): array
    {
        return [];
    }

    /**
     * Widens a member search to the nickname with `$query->orWhere...`, where a
     * nickname is kept.
     *
     * @param  Builder<covariant Model>  $query
     */
    public function applyWirechatUsernameSearch(Builder $query, string $needle): void {}

    /**
     * Whether a search holds exactly what finds this account: its e-mail or its
     * username, with or without the at sign. A model that is also found by
     * something else extends this.
     */
    public function isOwnWirechatIdentifier(string $needle): bool
    {
        $needle = Str::lower(trim($needle));
        $email = Str::lower((string) $this->getAttribute('email'));
        $username = Str::lower((string) $this->getAttribute('wirechat_username'));

        return ($email !== '' && $needle === $email) || ($username !== '' && ltrim($needle, '@') === $username);
    }

    /**
     * Get the short subtitle shown under the user's Wirechat name.
     */
    public function getWirechatSubtitleAttribute(): ?string
    {
        return $this->attributes['wirechat_subtitle'] ?? null;
    }

    /** The subtitle, where the person's profile privacy lets the signed-in one see it. */
    public function getWirechatVisibleSubtitleAttribute(): ?string
    {
        $subtitle = $this->wirechat_subtitle;

        return filled($subtitle) && app(Privacy::class)->showsProfile($this) ? $subtitle : null;
    }

    /**
     * Get Wirechat avatar url
     */
    public function getWirechatAvatarUrlAttribute(): ?string
    {
        if (! app(Privacy::class)->showsPhoto($this)) {
            return null;
        }

        return $this->wirechat_avatar_url ?? $this->cover_url;
    }

    /**
     * Get Wirechat Profile Url
     * Customize this based on your routing or profile setup.
     */
    public function getWirechatProfileUrlAttribute(): ?string
    {
        return $this->wirechat_profile_url ?? $this->profile_url;
    }

    /**
     * Get unread messages count for the user, across all conversations or within a specific conversation.
     */
    public function getUnreadCount(?Conversation $conversation = null): int
    {
        // If a specific conversation is provided, use the conversation's getUnreadCountFor method
        if ($conversation) {
            return $conversation->getUnreadCountFor($this);
        }

        $conversationModelClass = Wirechat::conversationModelClass();

        return $conversationModelClass::getTotalUnreadCountFor($this);
    }

    /**
     * Define the relationship to the conversation.
     */
    public function belongsToConversation(Conversation $conversation, bool $withoutGlobalScopes = false): bool
    {
        // Only for the viewer's own access: others still see, and can remove, a member an age limit shuts out.
        $viewer = auth()->user();
        if (! $withoutGlobalScopes && $viewer instanceof Model && $viewer->is($this) && Access::ageLocked($this, $conversation)) {
            return false;
        }

        if (! $withoutGlobalScopes && Access::checkingMember($this, $conversation)) {
            return true;
        }

        if ($conversation->relationLoaded('participants') && ! $withoutGlobalScopes) {
            return $conversation->participants->contains(fn (Participant $member) => $member->isParticipantable($this));
        }

        $participants = $conversation->participants();

        if ($withoutGlobalScopes) {
            $participants->withoutGlobalScopes();
        }

        // If not loaded, perform the query
        return $participants
            ->whereParticipantable($this)
            ->exists();
    }

    /**
     * Delete a conversation
     */
    public function deleteConversation(Conversation $conversation): void
    {

        // use already created methods inside conversation model
        $conversation->deleteFor($this);
    }

    /**
     * Clear a conversation
     */
    public function clearConversation(Conversation $conversation)
    {

        // use already created methods inside conversation model
        $conversation->clearFor($this);
    }

    /**
     * Check if the user has a private conversation with another user.
     */
    public function hasConversationWith(Model $user): bool
    {
        return ConversationPair::exists($this, $user);
    }

    /**
     * Check if the user has deleted a conversation.
     *
     * @param  Conversation  $conversation  The conversation to check for deletion status.
     * @param  bool  $checkDeletionExpired  Optional. When true, checks if the deletion has "expired."
     *                                      Deletion is considered expired if the conversation has been updated after it was deleted by the user.
     *                                      Default is false, which checks only if the conversation has been deleted, regardless of updates.
     * @return bool True if the conversation is deleted, false otherwise.
     */
    public function hasDeletedConversation(Conversation $conversation, bool $checkDeletionExpired = false): bool
    {
        $participant = $conversation->participant($this);

        return $participant?->hasDeletedConversation($checkDeletionExpired);
    }

    public function conversationDeletionExpired(Conversation $conversation): bool
    {

        return $this->hasDeletedConversation($conversation, true);
    }

    /* Checking roles in conversation */

    /**
     * Check if the user is an admin in a specific conversation.
     * Or if is owner , because owner can also be admin
     */
    public function isAdminIn(Group|Conversation $entity): bool
    {

        // check if is not Conversation model
        if (! ($entity instanceof Conversation)) {

            $conversation = $entity->conversation;
        }
        // means it is group to get Parent Relationship
        else {

            $conversation = $entity;
        }

        $pariticipant = $conversation->participant($this);

        return $pariticipant->isAdmin() || $pariticipant->isOwner();
    }

    /**
     * Check if the user is the owner of a specific conversation.
     */
    public function isOwnerOf(Group|Conversation $entity): bool
    {

        // check if is not Conversation model
        if (! ($entity instanceof Conversation)) {

            $conversation = $entity->conversation;
        }
        // means it is grouped to get Parent Relationship
        else {

            $conversation = $entity;
        }
        // If not loaded, perform the query
        $pariticipant = $conversation->participant($this);

        return (bool) $pariticipant?->isOwner();
    }
}
