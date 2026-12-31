<?php

namespace Wirechat\Wirechat\Actions\Messages;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Events\MessageReactionUpdated;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\OpenChat;
use Wirechat\Wirechat\Services\Posting;
use Wirechat\Wirechat\Support\MessageDelivery;
use Wirechat\Wirechat\Support\WriteTransaction;

/**
 * Adds or replaces a participant's reaction to a message, or removes it when the
 * same emoji is chosen again.
 *
 * A screen calls react(), with its guards, after it has checked that the viewer
 * may view the chat and that no PIN closes it. handle() only writes: its caller
 * authorizes and checks the emoji first.
 */
class ToggleReaction
{
    /**
     * @param  mixed  $receiver  the other person of a private chat
     * @param  string  $token  the message's key, encrypted as its row carries it
     * @param  Closure(Participant): bool  $mayPost  the screen's answer to Posting::allows()
     * @param  Closure(): void  $limit  counts the write against the account's minute
     * @param  Closure(Message, bool): void  $saved  runs between the write and its announcement; true for a first reaction
     * @param  ?bool  $wanted  whether the reaction is to be there; a screen that may repeat a request says so,
     *                         and null turns it over
     */
    public function react(
        Panel $panel,
        Model|Authenticatable|null $viewer,
        Conversation $conversation,
        mixed $receiver,
        string $token,
        string $emoji,
        Closure $mayPost,
        Closure $limit,
        Closure $saved,
        ?bool $wanted = null,
    ): Written {
        abort_unless($viewer !== null, 401);
        abort_unless($panel->hasMessageReactions(), 403);

        $message = app(OpenChat::class)->message($panel, $viewer, $conversation, $token);
        $participant = app(Posting::class)->participant($viewer, $conversation, $receiver, $mayPost);

        abort_if(isset($message->meta['service']), 403);
        abort_unless(in_array($emoji, $panel->getReactionEmojis(), true), 422);

        $limit();

        $write = fn (): Written|bool|null => $wanted !== null && $this->has($message, $participant, $emoji) === $wanted
            ? Written::unchanged()
            : $this->handle($message, $participant, $emoji);
        // Looked at and turned over under the write lock: a repeat that runs beside it must not turn it back.
        $added = $wanted === null ? $write() : WriteTransaction::run($message, $write);

        if ($added instanceof Written) {
            return $added;
        }

        if ($added === null) {
            return Written::incomplete();
        }

        $saved($message, $added);
        // In a chat with oneself the others are the person's other tabs and devices.
        MessageDelivery::toOthers($message, new MessageReactionUpdated($message, $panel->getId()));

        return Written::done();
    }

    /** Whether the participant's reaction to the message is this emoji. */
    private function has(Message $message, Participant $participant, string $emoji): bool
    {
        // Compared in PHP, as handle() does.
        return Wirechat::messageReactionModelClass()::query()->useWritePdo()
            ->where(['message_id' => $message->getKey(), 'participant_id' => $participant->getKey()])
            ->first()?->emoji === $emoji;
    }

    /**
     * @return bool|null Null when nothing changed, true for a first reaction,
     *                   false for a replaced or removed one.
     */
    public function handle(Message $message, Participant $participant, string $emoji): ?bool
    {
        $key = ['message_id' => $message->getKey(), 'participant_id' => $participant->getKey()];
        $reactionModel = Wirechat::messageReactionModelClass();
        $existing = $reactionModel::query()->useWritePdo()->where($key)->first();

        // Compared in PHP: some database collations treat different emojis as equal.
        if ($existing?->emoji === $emoji) {
            $changed = $existing->delete();
        } else {
            // Reuse the toggle lookup. A concurrent insert can win the unique
            // pair after a miss. In that case apply the requested choice to it.
            $reaction = $existing ?? $reactionModel::query()->createOrFirst($key, ['emoji' => $emoji]);
            $changed = $reaction->exists
                && ($reaction->wasRecentlyCreated || $reaction->fill(['emoji' => $emoji])->save());
        }

        if (! $changed) {
            return null;
        }

        // Read after the write: a replaced reaction already carries the new emoji.
        return $existing?->emoji !== $emoji;
    }
}
