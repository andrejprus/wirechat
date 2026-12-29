<?php

namespace Wirechat\Wirechat\Actions\SecretChats;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Wirechat\Wirechat\Actions\Messages\AnnounceMessage;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\SecretChats;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\MessageDelivery;
use Wirechat\Wirechat\Support\WriteTransaction;

/**
 * Stores one encrypted message and announces it. The caller authorizes the reader,
 * validates the shape and rate limits.
 */
class StoreSecretMessage
{
    /**
     * @param  Model|null  $peer  The other side of the user's chat, or null for a group.
     * @param  string  $body  The envelope as the browser sent it.
     * @param  mixed  $reply  The id of the message replied to, as validated, or null.
     * @return Message|null Null when this envelope was stored before.
     */
    public function handle(
        Conversation $chat,
        Participant $participant,
        Model $user,
        ?Model $peer,
        Panel $panel,
        #[\SensitiveParameter] string $body,
        mixed $reply = null,
    ): ?Message {
        $secrets = app(SecretChats::class);

        try {
            $message = WriteTransaction::run($chat, function () use ($secrets, $chat, $participant, $user, $peer, $panel, $body, $reply): Message {
                // Membership and the key are checked under the write lock the message is stored with.
                abort_unless($user->belongsToConversation($chat) && $secrets->canSend($chat, $user, $peer), 403, __('wirechat::errors.cannot_message_user'));
                $envelope = $secrets->accept($chat, $user, $peer, $body);

                if ($reply !== null) {
                    $replied = $chat->messages()->whereKey($reply)
                        // As in the chat's state: a group member is shown nothing from before they joined.
                        ->when($peer === null, static fn ($query) => $query->where($query->qualifyColumn('created_at'), '>=', $participant->getAttribute('created_at')))
                        ->first();
                    abort_if($replied === null, 422);
                    // The same rules as a reply written on the chat screen.
                    abort_unless($panel->hasMessageReplyAction() && ! isset($replied->meta['service'])
                        && Access::message($user, 'reply', $replied, $chat, $participant), 403);
                }

                $message = Wirechat::messageModelClass()::create([
                    'conversation_id' => $chat->getKey(), 'participant_id' => $participant->getKey(),
                    'reply_id' => $reply, 'body' => $body,
                ]);
                abort_unless($message->exists, 422);

                // The same message cannot be stored twice, whether retried or replayed.
                $secrets->query('messages')->insert(['conversation_id' => $chat->getKey(), 'uuid' => $envelope['u'], 'message_id' => $message->getKey()]);
                $participant->update(['last_active_at' => now()]);
                $chat->updated_at = now();
                $chat->save();

                return $message;
            });
        } catch (UniqueConstraintViolationException) {
            return null;
        }

        $panelId = $panel->getId();

        // Listeners read the body as "Encrypted message".
        MessageDelivery::afterCommit($message, static fn () => app(AnnounceMessage::class)->handle($chat, $message, $panelId));
        $chat->markAsRead($user);

        return $message;
    }
}
