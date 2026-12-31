<?php

namespace Wirechat\Wirechat\Services;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\RateLimiter;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\MessageRequest;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Support\Access;

/**
 * Who may write into a chat, and how much. A caller that writes has checked
 * before this that the viewer may view the chat and that no PIN closes it.
 */
class Posting
{
    /** Whether the other person of a private chat takes messages from the viewer. */
    public function peerAccepts(Model|Authenticatable|null $viewer, ?Conversation $conversation, mixed $receiver): bool
    {
        if (! $conversation?->isPrivate() || ! $receiver instanceof Model) {
            return true;
        }

        return $viewer !== null && method_exists($viewer, 'canSendMessageTo') && $viewer->canSendMessageTo($receiver);
    }

    /**
     * Whether the viewer may currently write into the chat as this participant,
     * which has to be their own: a browser may have named it.
     *
     * @param  mixed  $receiver  the other person of a private chat
     * @param  Closure(): bool  $peerAccepts  asked for a private chat only
     */
    public function allows(
        Panel $panel,
        Model|Authenticatable|null $viewer,
        Conversation $conversation,
        ?Participant $participant,
        mixed $receiver,
        Closure $peerAccepts,
    ): bool {
        if (! $participant instanceof Participant || ! $viewer instanceof Model
            || (string) $participant->conversation_id !== (string) $conversation->getKey()
            || (string) $participant->participantable_id !== (string) $viewer->getKey()
            || $participant->participantable_type !== $viewer->getMorphClass()) {
            return false;
        }

        // A secret chat is written on its own page, which checks its keys and envelope.
        if (app(SecretChats::class)->isSecret($conversation->getKey())) {
            return false;
        }

        if ($conversation->isPrivate()) {
            return $peerAccepts()
                && Access::conversation($viewer, 'sendMessage', $conversation, $participant, $receiver instanceof Model ? $receiver : null);
        }

        if ($conversation->isSelf() && ! $panel->hasSelfMessaging()) {
            return false;
        }

        return Access::post($viewer, $conversation, $participant);
    }

    /**
     * The viewer's participant for a write into the chat, read fresh. Refuses
     * whoever may not write there, by the package's rules or by a host's policy.
     *
     * @param  mixed  $receiver  the other person of a private chat
     * @param  Closure(Participant): bool  $mayPost  the screen's answer to allows()
     */
    public function participant(Model|Authenticatable|null $viewer, Conversation $conversation, mixed $receiver, Closure $mayPost): Participant
    {
        $participant = $conversation->participant($viewer);

        abort_unless($participant !== null && $mayPost($participant), 403);

        // Honour a host policy that stops this user from writing here.
        abort_unless(Access::conversation($viewer, 'sendMessage', $conversation, $participant, $receiver instanceof Model ? $receiver : null), 403);

        return $participant;
    }

    /**
     * The guards of a send from the composer, in their order.
     *
     * @param  ?Model  $participant  the viewer's own, as the screen knows it
     * @param  mixed  $receiver  the other person of a private chat
     * @param  ?Message  $reply  the message being answered
     * @param  Closure(): bool  $peerAccepts  asked for a private chat only
     * @param  Closure(Participant): bool  $mayPost  the screen's answer to allows()
     * @return Participant the viewer's participant, read fresh
     */
    public function authorizeSend(
        Panel $panel,
        Model|Authenticatable|null $viewer,
        Conversation $conversation,
        ?Model $participant,
        mixed $receiver,
        ?Message $reply,
        Closure $peerAccepts,
        Closure $mayPost,
    ): Participant {
        abort_unless($viewer !== null, 401);
        abort_unless($participant !== null, 403, __('wirechat::chat.message_request.messages.accept_required'));

        if ($conversation->isPrivate() && $receiver instanceof Model) {
            abort_unless($peerAccepts(), 403, __('wirechat::errors.cannot_message_user'));
        }

        // Membership, role and group settings may have changed since the chat was opened.
        $participant = $this->participant($viewer, $conversation, $receiver, $mayPost);

        if ($reply !== null) {
            abort_unless($panel->hasMessageReplyAction()
                && Access::message($viewer, 'reply', $reply, $conversation, $participant), 403);
        }

        return $participant;
    }

    /** Counts one write of an account against its minute, and refuses the one too many. */
    public function countAgainstLimit(Model|Authenticatable|null $user): void
    {
        $perMinute = max(1, (int) config('wirechat.messages_per_minute', 60));
        // Ids repeat across participant models, so the type is part of the key.
        $key = 'send-message:'.$user?->getMorphClass().':'.$user?->getAuthIdentifier();

        if (RateLimiter::tooManyAttempts($key, $perMinute)) {
            abort(429, __('wirechat::chat.messages.rate_limit'), ['Retry-After' => RateLimiter::availableIn($key)]);
        }

        RateLimiter::increment($key);
    }

    /**
     * Takes the slots that a waiting message request still leaves its sender.
     * Without room nothing is taken, and the answer says why.
     */
    public function reservePending(Panel $panel, Conversation $conversation, MessageRequest $request, int $count): ?string
    {
        $limit = $conversation->pendingMessageLimit($panel);

        if ($request->reservePendingMessages($count, $limit)) {
            return null;
        }

        return (string) __('wirechat::chat.message_request.messages.pending_limit', [
            'limit' => $limit,
            'remaining' => max(0, $limit - $request->usedPendingMessages()),
        ]);
    }
}
