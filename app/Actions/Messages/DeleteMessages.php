<?php

namespace Wirechat\Wirechat\Actions\Messages;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Throwable;
use Wirechat\Wirechat\Events\MessageDeleted;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Support\LiveUpdates;
use Wirechat\Wirechat\Support\MessageDelivery;

/**
 * Deletes messages, for the actor alone or for everyone. The caller authorizes
 * every one of them first, then announces what is returned.
 */
class DeleteMessages
{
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
