<?php

namespace Wirechat\Wirechat\Actions\Chats;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\MessageForwarder;
use Wirechat\Wirechat\Services\OpenChat;
use Wirechat\Wirechat\Support\Access;

/**
 * The private chat with a person a message of the open chat names: whom it was
 * forwarded from, or somebody named on a photo. Who that is comes from the stored
 * message, never from the browser. The caller has checked that the viewer may
 * view the chat and that no PIN closes it.
 */
class OpenChatFromMessage
{
    /**
     * @param  string  $token  the message's key, encrypted as its row carries it
     * @param  Closure(): bool  $withinLimit  counts an opened chat against the account's minute, false past it
     * @param  Closure(string): void  $warn  tells the viewer why no chat was opened
     * @return Conversation|null null when there is nothing to go to
     */
    public function forwardAuthor(
        Panel $panel,
        ?Authenticatable $viewer,
        Conversation $conversation,
        string $token,
        Closure $withinLimit,
        Closure $warn,
    ): ?Conversation {
        $message = app(OpenChat::class)->message($panel, $viewer, $conversation, $token);
        $origin = $message->isTampered() ? null : data_get($message->meta, 'forwarded');
        $author = is_array($origin) ? app(MessageForwarder::class)->author($origin) : null;

        abort_unless($author !== null && $panel->hasMessageForwarding(), 404);

        if ($viewer instanceof Model && $author->is($viewer)) {
            return null;
        }

        abort_unless(Access::createChats($viewer) && $viewer->canSendMessageTo($author), 403, __('wirechat::errors.cannot_message_user'));

        return $this->open($panel, $viewer, $author, $withinLimit, $warn);
    }

    /**
     * @param  string  $token  the key of the photo's message, encrypted as its row carries it
     * @param  int  $index  which of the people named on it
     * @param  Closure(): bool  $withinLimit
     * @param  Closure(string): void  $warn
     */
    public function taggedPerson(
        Panel $panel,
        ?Authenticatable $viewer,
        Conversation $conversation,
        string $token,
        int $index,
        Closure $withinLimit,
        Closure $warn,
    ): ?Conversation {
        $message = app(OpenChat::class)->message($panel, $viewer, $conversation, $token);
        $tag = data_get($message->meta, "mentions.$index");
        abort_unless($message->isAttachment() && is_array($tag), 404);

        $member = $conversation->participants()->with('participantable')->get()->first(
            fn (Participant $participant): bool => $participant->participantable_type === ($tag['type'] ?? null)
                && (string) $participant->participantable_id === (string) ($tag['id'] ?? ''),
        );
        $person = $member?->participantable;
        if (! $person instanceof Model || ! $viewer instanceof Model || $person->is($viewer)) {
            return null;
        }

        if (! Access::createChats($viewer) || ! $viewer->canSendMessageTo($person)) {
            $warn(__('wirechat::errors.cannot_message_user'));

            return null;
        }

        return $this->open($panel, $viewer, $person, $withinLimit, $warn);
    }

    /**
     * @param  Closure(): bool  $withinLimit
     * @param  Closure(string): void  $warn
     */
    private function open(Panel $panel, Authenticatable $viewer, Model $person, Closure $withinLimit, Closure $warn): ?Conversation
    {
        if (! $withinLimit()) {
            return null;
        }

        $conversation = app(OpenPrivateChat::class)->handle($viewer, $person, $panel);

        if (! $conversation) {
            $warn(__('wirechat::chat.message_request.messages.unavailable'));

            return null;
        }

        return $conversation;
    }
}
