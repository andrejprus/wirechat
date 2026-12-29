<?php

namespace Wirechat\Wirechat\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use WeakMap;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\AgeRestrictions;

/**
 * The single place where Wirechat asks whether an actor may do something.
 *
 * Membership is checked here, outside the Gate, so that a Gate::before callback
 * or a custom policy can never grant a non-member access to a conversation.
 */
class Access
{
    /** @var WeakMap<Conversation, Model|Authenticatable>|null */
    private static ?WeakMap $checkingMember = null;

    public static function createChats(Model|Authenticatable|null $user): bool
    {
        return $user !== null
            && static::inspect($user, 'createChats', Wirechat::conversationModelClass(), Wirechat::conversationPolicyClass());
    }

    public static function createGroups(Model|Authenticatable|null $user): bool
    {
        return $user !== null
            && static::inspect($user, 'createGroups', Wirechat::groupModelClass(), Wirechat::groupPolicyClass());
    }

    /**
     * The user model's canAccessWirechatPanel() decides who may use a panel.
     * A model without the method is not restricted.
     */
    public static function panel(Model|Authenticatable $user, Panel $panel): bool
    {
        return ! method_exists($user, 'canAccessWirechatPanel') || $user->canAccessWirechatPanel($panel);
    }

    /**
     * Whether the user may open a conversation. This includes recipients of a
     * pending message request, as decided by canAccessConversation().
     */
    public static function viewChat(Model|Authenticatable|null $user, Conversation $conversation): bool
    {
        return $user !== null
            && ! static::closedSelfChat($conversation)
            && ! static::ageLocked($user, $conversation)
            && $user->canAccessConversation($conversation)
            && static::inspect($user, 'viewChat', $conversation, Wirechat::conversationPolicyClass());
    }

    /** Whether the current panel, or the default one, lets people write to themselves. */
    public static function selfMessaging(): bool
    {
        return Wirechat::currentPanel()?->hasSelfMessaging() ?? true;
    }

    /**
     * A chat with oneself where the panel has none: nobody opens, lists or
     * changes it. What is stored there stays.
     */
    public static function closedSelfChat(Conversation $conversation): bool
    {
        return $conversation->isSelf() && ! static::selfMessaging();
    }

    /** Whether a chat may be cleared or deleted: a group is left instead, and a waiting message request is answered first. */
    public static function removableChat(Conversation $conversation): bool
    {
        return ! $conversation->isGroup() && ! $conversation->hasActiveMessageRequest();
    }

    /** A minimum age shuts out members too, whatever else would let them in. */
    public static function ageLocked(Model|Authenticatable $user, Conversation $conversation): bool
    {
        return app(AgeRestrictions::class)->locks($conversation, $user);
    }

    public static function conversation(Model|Authenticatable|null $user, string $ability, Conversation $conversation, ?Participant $participant = null, mixed ...$arguments): bool
    {
        $participant = self::ownParticipant($user, $conversation, $participant);

        return static::isMember($user, $conversation, $participant)
            && ($ability !== 'viewChat' || self::allowsMember($user, $conversation))
            && static::inspect($user, $ability, $conversation, Wirechat::conversationPolicyClass(), $arguments);
    }

    /**
     * Whether a member may write into a conversation: the group's own setting,
     * whether the other person of a private chat takes messages from the user,
     * and the sendMessage ability. Callers pass no peer for groups and self
     * chats, and add their own checks.
     */
    public static function post(Model|Authenticatable $user, Conversation $conversation, Participant $participant, ?Model $peer = null): bool
    {
        return $conversation->acceptsPostsFrom($participant)
            && ($peer === null || ! method_exists($user, 'canSendMessageTo') || $user->canSendMessageTo($peer))
            && static::conversation($user, 'sendMessage', $conversation, $participant, $peer);
    }

    /**
     * The host's conversation rule can call belongsToConversation again. Reuse
     * only the membership just checked for these two instances, never a policy
     * result. Nested calls restore the outer check, including on exceptions.
     */
    private static function allowsMember(Model|Authenticatable $user, Conversation $conversation): bool
    {
        self::$checkingMember ??= new WeakMap;
        $previous = self::$checkingMember[$conversation] ?? null;
        self::$checkingMember[$conversation] = $user;

        try {
            return $user->canAccessConversation($conversation);
        } finally {
            if ($previous === null) {
                unset(self::$checkingMember[$conversation]);
            } else {
                self::$checkingMember[$conversation] = $previous;
            }
        }
    }

    /** @internal */
    public static function checkingMember(Model|Authenticatable $user, Conversation $conversation): bool
    {
        return (self::$checkingMember[$conversation] ?? null) === $user;
    }

    public static function group(Model|Authenticatable|null $user, string $ability, ?Group $group, ?Participant $participant = null): bool
    {
        $conversation = $group?->conversation;
        $participant = $conversation !== null ? self::ownParticipant($user, $conversation, $participant) : null;

        return $conversation !== null
            && static::conversation($user, 'viewChat', $conversation, $participant)
            && static::inspect($user, $ability, $group, Wirechat::groupPolicyClass(), [$participant]);
    }

    public static function message(Model|Authenticatable|null $user, string $ability, Message $message, ?Conversation $context = null, ?Participant $participant = null): bool
    {
        // Reuse the open conversation when the message belongs to it.
        $conversation = $context !== null && (string) $context->getKey() === (string) $message->conversation_id
            ? $context
            : $message->conversation;

        // A policy must never see rights the user holds in another conversation.
        if ($context !== null && $context !== $conversation) {
            $context = $conversation;
        }

        $participant = $conversation !== null ? self::ownParticipant($user, $conversation, $participant) : null;

        return $conversation !== null
            && static::isMember($user, $conversation, $participant)
            && static::inspect($user, $ability, $message, Wirechat::messagePolicyClass(), [$context, $participant]);
    }

    protected static function isMember(Model|Authenticatable|null $user, Conversation $conversation, ?Participant $participant): bool
    {
        if ($user === null || static::closedSelfChat($conversation) || static::ageLocked($user, $conversation)) {
            return false;
        }

        return $participant !== null || $user->belongsToConversation($conversation);
    }

    /**
     * A record passed along to save a query counts only as the user's own place in
     * this conversation. Any other one, or one left behind, is dropped: policies
     * read the role from it.
     */
    private static function ownParticipant(Model|Authenticatable|null $user, Conversation $conversation, ?Participant $participant): ?Participant
    {
        return $user !== null && $participant !== null
            && (string) $participant->conversation_id === (string) $conversation->getKey()
            && (string) $participant->participantable_id === (string) $user->getKey()
            && $participant->participantable_type === $user->getMorphClass()
            && ! $participant->hasExited()
            && ! $participant->isRemovedByAdmin() ? $participant : null;
    }

    /**
     * @param  Model|class-string  $subject
     * @param  class-string  $fallbackPolicy
     * @param  array<int, mixed>  $arguments
     */
    protected static function inspect(Model|Authenticatable $user, string $ability, Model|string $subject, string $fallbackPolicy, array $arguments = []): bool
    {
        $gate = Gate::forUser($user);
        $policy = $gate->getPolicyFor($subject);

        // A host policy written for other purposes may not know this ability.
        // forUser() returns a copy, so this fallback does not change the app's Gate.
        if (! is_object($policy) || ! method_exists($policy, $ability)) {
            $gate->policy(is_string($subject) ? $subject : $subject::class, $fallbackPolicy);
        }

        return $gate->allows($ability, [$subject, ...$arguments]);
    }
}
