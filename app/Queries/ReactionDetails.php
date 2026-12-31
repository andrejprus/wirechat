<?php

namespace Wirechat\Wirechat\Queries;

use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Message;

/** Who left which reaction on a message that the viewer was checked to see. */
class ReactionDetails
{
    private const int ROWS = 100;

    /**
     * Newest first.
     *
     * @return list<array{name: string, avatar: ?string, emoji: string}>
     */
    public function of(Message $message): array
    {
        $reactions = Wirechat::messageReactionModelClass()::query()
            ->where('message_id', $message->getKey())
            ->with('participant.participantable')
            ->latest('updated_at')->latest('id')
            ->limit(self::ROWS)->get();

        $details = [];
        foreach ($reactions as $reaction) {
            $person = $reaction->participant?->participantable;
            $details[] = [
                'name' => (string) ($person->wirechat_name ?? __('wirechat::chat.labels.user')),
                'avatar' => $person?->wirechat_avatar_url,
                'emoji' => (string) $reaction->emoji,
            ];
        }

        return $details;
    }
}
