<?php

namespace Wirechat\Wirechat\Actions\SecretChats;

use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Enums\ConversationType;
use Wirechat\Wirechat\Enums\ParticipantRole;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Services\SecretChats;
use Wirechat\Wirechat\Support\WriteTransaction;

/**
 * Finds the secret chat of two people or makes it, next to the ordinary chat they
 * share. The caller authorizes and rate limits.
 */
class StartSecretChat
{
    /** @return int|string The id of the secret chat. */
    public function handle(Model $user, Model $peer): int|string
    {
        $secrets = app(SecretChats::class);
        $pair = $secrets->pair($user, $peer);
        $existing = $secrets->query('chats')->where('pair', $pair)->value('conversation_id');

        $id = $existing ?? WriteTransaction::run(Wirechat::conversationModel(), function () use ($secrets, $user, $peer, $pair) {
            $held = $secrets->query('chats')->where('pair', $pair)->value('conversation_id');

            if ($held !== null) {
                return $held;
            }

            $chat = Wirechat::conversationModel();
            $chat->type = ConversationType::PRIVATE;
            $chat->save();

            // Flagged before anybody joins, so that no request ever sees it as an ordinary chat.
            $secrets->query('chats')->insert(['conversation_id' => $chat->getKey(), 'pair' => $pair, 'created_at' => now(), 'updated_at' => now()]);

            foreach ([$user, $peer] as $member) {
                Wirechat::participantModelClass()::firstOrCreate(
                    ['conversation_id' => $chat->getKey(), 'participantable_type' => $member->getMorphClass(), 'participantable_id' => (string) $member->getKey()],
                    ['role' => ParticipantRole::OWNER]
                );
            }

            return $chat->getKey();
        });

        $secrets->forgetChats();

        return $id;
    }
}
