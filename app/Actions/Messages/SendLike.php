<?php

namespace Wirechat\Wirechat\Actions\Messages;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Enums\MessageType;
use Wirechat\Wirechat\Exceptions\AlreadySent;
use Wirechat\Wirechat\Exceptions\MessageWriteCancelled;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\Posting;
use Wirechat\Wirechat\Support\MessageDelivery;
use Wirechat\Wirechat\Support\SendTokens;

/**
 * The heart, sent apart from the composer. Its guards, in their order:
 * mustBeOffered(), then isStored(), which lets a repeat through, then
 * authorize(). Before all of them come the caller's checks that the viewer may
 * view the chat and that no PIN closes it.
 */
class SendLike
{
    public function mustBeOffered(Panel $panel, ?Model $participant): void
    {
        abort_unless($panel->hasHeart(), 403);
        abort_unless($participant !== null, 403, __('wirechat::chat.message_request.messages.accept_required'));
    }

    /**
     * Whether the heart of this token is stored already: it was accepted,
     * whatever would refuse it now.
     *
     * @param  Closure(): bool  $mayRead  whether the viewer may still read the chat
     */
    public function isStored(Model $participant, mixed $token, Closure $mayRead): bool
    {
        $token = SendTokens::clean($token);

        return $token !== null && $mayRead() && SendTokens::has($participant, $token);
    }

    /**
     * @param  mixed  $receiver  the other person of a private chat
     * @param  Closure(): bool  $peerAccepts  asked for a private chat only
     * @param  Closure(Participant): bool  $mayPost  the screen's answer to Posting::allows()
     * @return Participant the viewer's participant, read fresh
     */
    public function authorize(Model|Authenticatable|null $viewer, Conversation $conversation, mixed $receiver, Closure $peerAccepts, Closure $mayPost): Participant
    {
        if ($conversation->isPrivate() && $receiver instanceof Model) {
            abort_unless($peerAccepts(), 403, __('wirechat::errors.cannot_message_user'));
        }

        return app(Posting::class)->participant($viewer, $conversation, $receiver, $mayPost);
    }

    /**
     * @param  Model|Authenticatable  $account  the sender
     * @param  Model  $participant  theirs, as authorize() read it
     * @param  mixed  $token  the name the browser gives this heart, stored with it
     * @param  Closure(): void  $limit  counts one message against the account's minute
     * @param  Closure(Message): void  $announce  tells the others of the new message
     * @param  Closure(Message): void  $stored  shows it to its sender
     */
    public function handle(
        Panel $panel,
        Model|Authenticatable $account,
        Conversation $conversation,
        Model $participant,
        mixed $token,
        Closure $limit,
        Closure $announce,
        Closure $stored,
    ): Written {
        $token = SendTokens::clean($token);

        $limit();

        $request = $conversation->pendingRequestLimiting($account, $panel);

        if ($request && ($refusal = app(Posting::class)->reservePending($panel, $conversation, $request, 1)) !== null) {
            return Written::full($refusal);
        }

        $messageModel = Wirechat::messageModelClass();
        $connection = (new $messageModel)->getConnection();

        try {
            $message = $connection->transaction(function () use ($messageModel, $conversation, $participant, $token) {
                if ($token !== null) {
                    SendTokens::claim($participant, $token);
                }

                $message = $messageModel::create([
                    'conversation_id' => $conversation->id,
                    'participant_id' => $participant->getKey(),
                    'body' => '❤️',
                    'type' => MessageType::TEXT,
                ]);

                if (! $message->exists) {
                    throw new MessageWriteCancelled;
                }

                // For the order of the chat list.
                $conversation->updated_at = now();
                $conversation->save();

                return $message;
            });
        } catch (AlreadySent) {
            $request?->releasePendingMessages(1);

            return Written::repeated();
        } catch (MessageWriteCancelled) {
            $request?->releasePendingMessages(1);

            return Written::incomplete();
        } catch (\Throwable $failure) {
            $request?->releasePendingMessages(1);

            throw $failure;
        }

        $stored($message);

        MessageDelivery::afterCommit($message, fn () => $announce($message));

        return Written::done();
    }
}
