<?php

namespace Wirechat\Wirechat\Actions\Messages;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Throwable;
use Wirechat\Wirechat\Events\MessageDeleted;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\MessageForwarder;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\ClientValues;
use Wirechat\Wirechat\Support\LiveUpdates;
use Wirechat\Wirechat\Support\MessageDelivery;

/**
 * Deletes messages, for the actor alone or for everyone.
 *
 * A screen names them with message() or chosen(), which authorize every one, and
 * hands them to withdraw(). Before that it checks that the viewer may view the
 * chat and that no PIN closes it. handle() only deletes: its caller authorizes
 * and announces.
 */
class DeleteMessages
{
    /**
     * The message the viewer may delete as asked; refuses every other one.
     *
     * @param  string  $token  the message's key, encrypted as its row carries it
     * @param  ?Participant  $participant  the viewer's own, as the screen holds it; for everyone it is read fresh
     */
    public function message(
        Panel $panel,
        Model|Authenticatable|null $viewer,
        Conversation $conversation,
        string $token,
        bool $forEveryone,
        ?Participant $participant,
    ): Message {
        $message = $this->find($panel, $viewer, $conversation, $token);
        $this->authorize($viewer, $conversation, $message, $forEveryone, $forEveryone ? $conversation->participant($viewer) : $participant);

        return $message;
    }

    /**
     * The messages picked in the history: every one of them may be deleted, or none is.
     *
     * @param  mixed  $tokens  their keys, as the browser sent them
     * @param  ?Participant  $participant  the viewer's own, as the screen holds it; for everyone it is read fresh
     * @return Collection<int, Message>
     */
    public function chosen(
        Panel $panel,
        Model|Authenticatable|null $viewer,
        Conversation $conversation,
        mixed $tokens,
        bool $forEveryone,
        ?Participant $participant,
    ): Collection {
        abort_unless(is_array($tokens) && $tokens !== [] && count($tokens) <= MessageForwarder::LIMIT
            && array_all($tokens, fn (mixed $token): bool => is_string($token)), 422);

        // Tokens differ on every render, so only the decrypted messages tell duplicates.
        $messages = collect(array_values($tokens))
            ->map(fn (string $token): Message => $this->find($panel, $viewer, $conversation, $token))
            ->unique(fn (Message $message): mixed => $message->getKey());

        // Groups have no "delete for me".
        abort_if(! $forEveryone && $conversation->isGroup(), 403);

        $participant = $forEveryone ? $conversation->participant($viewer) : $participant;
        $messages->each(fn (Message $message) => $this->authorize($viewer, $conversation, $message, $forEveryone, $participant));

        return $messages;
    }

    /**
     * Deletes what message() or chosen() returned. What is gone for everyone is
     * announced after the screen has dropped it.
     *
     * @param  Collection<int, Message>  $messages
     * @param  Closure(Collection<int, Message>): void  $removed  given those that are gone, which a host may have narrowed
     */
    public function withdraw(
        Panel $panel,
        Conversation $conversation,
        Collection $messages,
        Model|Authenticatable $actor,
        bool $forEveryone,
        Closure $removed,
    ): void {
        $gone = $this->handle($conversation, $messages, $actor, $forEveryone);

        $removed($gone);

        if (! $forEveryone) {
            return;
        }

        $panelId = $panel->getId();

        foreach ($gone as $message) {
            MessageDelivery::afterCommit($message, function () use ($panelId, $conversation, $message) {
                try {
                    MessageDeleted::dispatch($message, $panelId);
                    app(AnnounceMessage::class)->toPendingRecipient($conversation, $message, $panelId);
                } catch (Throwable $failure) {
                    MessageDelivery::reportFailure(MessageDeleted::class, $failure);
                }
            });
        }
    }

    /**
     * @param  Collection<int, Message>  $messages  Messages of this conversation.
     * @return Collection<int, Message> Those that are gone, newest first: a host may veto some.
     */
    public function handle(Conversation $conversation, Collection $messages, Model|Authenticatable $actor, bool $forEveryone): Collection
    {
        // Newest first: a reply goes before the message it quotes, which then has none.
        $removed = collect();
        foreach ($messages->sortBy([['created_at', 'desc'], ['id', 'desc']]) as $message) {
            try {
                if ($this->delete($conversation, $message, $actor, $forEveryone)) {
                    $removed->push($message);
                }
            } catch (Throwable $failure) {
                // Nothing is gone yet: fail the request. Otherwise what is gone
                // must still leave the screen and be announced.
                if ($removed->isEmpty()) {
                    throw $failure;
                }
                MessageDelivery::reportFailure(MessageDeleted::class, $failure);
            }
        }

        // Hidden from the actor alone: their other tabs and devices drop it too,
        // told on their own channel, where nobody else hears it.
        if (! $forEveryone && $actor instanceof Model && ($first = $removed->first()) !== null) {
            app(LiveUpdates::class)->participant($first, $actor->getMorphClass(), $actor->getKey(), $conversation->getKey(), 'own-hidden');
        }

        return $removed;
    }

    /** A message of this chat that the viewer is a member of, named as its row names it. */
    private function find(Panel $panel, Model|Authenticatable|null $viewer, Conversation $conversation, string $token): Message
    {
        abort_unless($panel->hasDeleteMessageActions(), 403);
        abort_unless($viewer !== null, 401);

        $query = Wirechat::messageModelClass()::query();
        $message = $query->whereKey(ClientValues::recordKey($token, $query->getModel()))->firstOrFail();
        abort_unless((string) $message->conversation_id === (string) $conversation->getKey(), 403);
        abort_unless($message->conversation && $viewer->belongsToConversation($message->conversation), 403);
        // "X pinned a message" and its like are not messages to act on.
        abort_if(isset($message->meta['service']), 403);

        return $message;
    }

    private function authorize(Model|Authenticatable|null $viewer, Conversation $conversation, Message $message, bool $forEveryone, ?Participant $participant): void
    {
        $ability = $forEveryone ? 'deleteForEveryone' : 'deleteForMe';

        abort_unless(Access::message($viewer, $ability, $message, $conversation, $participant), 403);
    }

    /** Whether the message is gone as asked. */
    private function delete(Conversation $conversation, Message $message, Model|Authenticatable $actor, bool $forEveryone): bool
    {
        if ($forEveryone) {
            // A quoted parent remains available through the existing reply relation.
            return (bool) ($message->hasReply() ? $message->delete() : $message->forceDelete());
        }

        // A host can veto the final purge after both participants have already hidden the message.
        return $message->deleteFor($actor) !== false
            || ! $conversation->messages()->useWritePdo()->whereKey($message->getKey())->exists();
    }
}
