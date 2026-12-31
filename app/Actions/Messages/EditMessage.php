<?php

namespace Wirechat\Wirechat\Actions\Messages;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Enums\MessageType;
use Wirechat\Wirechat\Events\MessageUpdated;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\OpenChat;
use Wirechat\Wirechat\Services\Posting;
use Wirechat\Wirechat\Support\Mentions;
use Wirechat\Wirechat\Support\MessageDelivery;

/**
 * Changes the text of a sent message. The caller has checked that the viewer may
 * view the chat and that no PIN closes it.
 */
class EditMessage
{
    /** The first two guards of every edit. */
    public function mustBeOffered(Panel $panel, Model|Authenticatable|null $viewer): void
    {
        abort_unless($viewer !== null, 401);
        abort_unless($panel->hasEditMessageAction(), 403);
    }

    /**
     * The message the composer may change; refuses every other one.
     *
     * @param  mixed  $receiver  the other person of a private chat
     * @param  string  $token  the message's key, encrypted as its row carries it
     * @param  Closure(Participant): bool  $mayPost  the screen's answer to Posting::allows()
     */
    public function message(
        Panel $panel,
        Model|Authenticatable|null $viewer,
        Conversation $conversation,
        mixed $receiver,
        string $token,
        Closure $mayPost,
    ): Message {
        $this->mustBeOffered($panel, $viewer);

        $message = app(OpenChat::class)->message($panel, $viewer, $conversation, $token);
        app(Posting::class)->participant($viewer, $conversation, $receiver, $mayPost);

        abort_unless($message->ownedBy($viewer), 403);
        abort_if($message->isAttachment() || $message->isTampered() || blank($message->body), 403);

        return $message;
    }

    /**
     * The viewer's newest text that can still be changed, for ArrowUp in an empty
     * composer. Only to be offered: message() decides.
     */
    public function latest(Conversation $conversation, Model $participant): ?Message
    {
        return $conversation->messages()
            ->where('participant_id', $participant->getKey())
            ->where('type', MessageType::TEXT)
            ->latest('created_at')->latest('id')->limit(20)->get()
            // Bodies may be encrypted, so they are checked after reading.
            ->first(fn (Message $message): bool => ! $message->isTampered() && filled($message->body) && ! isset($message->meta['service']));
    }

    /** @return array<string, string> what a refused new text says */
    public function validationMessages(): array
    {
        $attribute = ['attribute' => __('wirechat::chat.inputs.message.label')];

        return [
            'editBody.required' => __('wirechat::validation.required', $attribute),
            'editBody.max' => __('wirechat::validation.max.string', $attribute),
        ];
    }

    /** @return array<string, string> the rules of the new text */
    public function rules(Panel $panel): array
    {
        return ['editBody' => 'required|string|max:'.$panel->getMaxMessageLength()];
    }

    /**
     * Saves the new text and tells the others.
     *
     * @param  mixed  $mentionIds  participants the browser picked
     * @param  Closure(array<string, string>): mixed  $validate  checks `editBody` against these rules
     * @param  Closure(): void  $limit  counts the write against the account's minute
     * @param  Closure(Message): void  $saved  runs between the write and its announcement
     */
    public function handle(
        Panel $panel,
        Model|Authenticatable|null $viewer,
        Conversation $conversation,
        mixed $receiver,
        string $token,
        string $body,
        mixed $mentionIds,
        Closure $mayPost,
        Closure $validate,
        Closure $limit,
        Closure $saved,
    ): Written {
        $message = $this->message($panel, $viewer, $conversation, $receiver, $token, $mayPost);

        $validate($this->rules($panel));

        $mentions = Mentions::resolve($conversation, $mentionIds, $body);
        $current = $message->meta['mentions'] ?? [];

        if ($body === (string) $message->body && Mentions::merge($current, $mentions) === Mentions::merge($current, [])) {
            return Written::unchanged();
        }

        $limit();

        // While a request is pending, new text counts like a new message.
        $request = $conversation->pendingRequestLimiting($viewer, $panel);

        if ($request && ($refusal = app(Posting::class)->reservePending($panel, $conversation, $request, 1)) !== null) {
            return Written::full($refusal);
        }

        $stored = false;
        try {
            $stored = $message->editBody($body, $mentions);
        } finally {
            if (! $stored) {
                $request?->releasePendingMessages(1);
            }
        }

        if (! $stored) {
            return Written::incomplete();
        }

        $saved($message);
        // In a chat with oneself the others are the person's other tabs and devices.
        MessageDelivery::toOthers($message, new MessageUpdated($message, $panel->getId()));

        return Written::done();
    }
}
