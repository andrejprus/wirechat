<?php

namespace Wirechat\Wirechat\Actions\Messages;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\ClientValues;

/**
 * Which message the composer answers, and which part of it. The browser only
 * names them: by the token of the message and by the words it saw. The caller
 * has checked that the viewer may view the chat and that no PIN closes it.
 */
class ChooseReply
{
    /**
     * The message a reply may answer; refuses every other one.
     *
     * @param  ?Participant  $participant  the viewer's own
     * @param  string  $token  the message's key, encrypted as its row carries it
     */
    public function handle(Panel $panel, Model|Authenticatable|null $viewer, Conversation $conversation, ?Participant $participant, string $token): Message
    {
        abort_unless($panel->hasMessageReplyAction(), 403);

        $message = $this->named($conversation, $token)->firstOrFail();

        abort_unless($viewer->belongsToConversation($conversation), 403);
        abort_if(isset($message->meta['service']), 403);
        abort_unless(Access::message($viewer, 'reply', $message, $conversation, $participant), 403);

        return $message;
    }

    /**
     * The message of this chat that a token names, or null once it is gone. It asks
     * nothing about who may answer it: handle() does, before anything is stored.
     */
    public function find(Conversation $conversation, string $token): ?Message
    {
        return $this->named($conversation, $token)->first();
    }

    /** Asked before the reply of a quote is chosen. */
    public function mustOfferQuotes(Panel $panel): void
    {
        abort_unless($panel->hasMessageQuoteAction(), 403);
    }

    /**
     * The quoted part, if the message has it; without it the reply is a plain one.
     *
     * @return array{id: int, text: string, offset: int}|null
     */
    public function quote(Message $message, mixed $text, mixed $offset): ?array
    {
        if (is_string($text) && ($found = $message->findQuote($text, is_int($offset) ? $offset : 0))) {
            return ['id' => (int) $message->getKey(), 'text' => $found['text'], 'offset' => $found['offset']];
        }

        return null;
    }

    /**
     * The quote, while it still belongs to the message being answered.
     *
     * @param  array{id: int, text: string, offset: int}|null  $quote
     * @return array{id: int, text: string, offset: int}|null
     */
    public function active(?array $quote, ?Message $reply): ?array
    {
        return $quote !== null && $quote['id'] === (int) $reply?->getKey() ? $quote : null;
    }

    /**
     * Names the quoted part the composer holds: another part of the same message is another send.
     *
     * @param  array{id: int, text: string, offset: int}|null  $quote  the active one
     */
    public function key(?array $quote): ?string
    {
        return $quote === null ? null : $quote['offset'].':'.$quote['text'];
    }

    /**
     * The `meta` entry for the reply being sent. A quote that left the original
     * since it was chosen is dropped, and the reply goes without it.
     *
     * @param  array{id: int, text: string, offset: int}|null  $quote  the active one
     * @return array<string, mixed>
     */
    public function meta(Panel $panel, Conversation $conversation, ?array $quote): array
    {
        if ($quote === null || ! $panel->hasMessageQuoteAction()) {
            return [];
        }

        $query = Wirechat::messageModelClass()::query();
        $found = $query->whereKey($quote['id'])->where('conversation_id', $conversation->id)
            ->first()?->findQuote($quote['text'], $quote['offset']);

        return $found ? Wirechat::messageModelClass()::quoteMeta($found) : [];
    }

    /** @return Builder<Message> */
    private function named(Conversation $conversation, string $token): Builder
    {
        $query = Wirechat::messageModelClass()::query();

        return $query->whereKey(ClientValues::recordKey($token, $query->getModel()))
            ->where('conversation_id', $conversation->id);
    }
}
