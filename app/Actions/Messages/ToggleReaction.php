<?php

namespace Wirechat\Wirechat\Actions\Messages;

use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;

/**
 * Adds or replaces a participant's reaction to a message, or removes it when the
 * same emoji is chosen again. The caller authorizes and checks the emoji first.
 */
class ToggleReaction
{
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
