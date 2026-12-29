<?php

namespace Wirechat\Wirechat\Queries;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Actions\Messages\SplitMessage;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Support\SendTokens;

/**
 * What the composer asks about a text that it sent and heard nothing of, or left
 * behind while it was being sent, so that it neither offers it again as a draft nor
 * posts it twice. Everything here comes from the browser and is checked.
 *
 * Each question takes the viewer's own participant and `$mayRead`, which says whether
 * the viewer may still read the chat; it is asked only for input that passed.
 */
class SentDraft
{
    /**
     * Whether the send with this token stored this text.
     *
     * @param  Closure(): bool  $mayRead
     */
    public function delivered(?Model $participant, mixed $token, mixed $text, Closure $mayRead): bool
    {
        $token = SendTokens::clean($token);

        return $token !== null && is_string($text) && $participant && $mayRead()
            && SendTokens::delivered($participant, $token, $text);
    }

    /**
     * Whether the text arrived: looks only at the viewer's own messages in this chat
     * since the send began, that many seconds ago.
     *
     * @param  Closure(): bool  $mayRead
     */
    public function sent(Conversation $conversation, ?Model $participant, mixed $text, mixed $seconds, Closure $mayRead): bool
    {
        if (! $this->mayRepeat($participant, $text, $seconds, $mayRead)) {
            return false;
        }

        // Bodies may be encrypted, so they are compared after reading.
        return $conversation->messages()
            ->where('participant_id', $participant->getKey())
            ->where('created_at', '>=', now()->subSeconds(min($seconds, 31_536_000) + 60))
            ->latest('id')->limit(20)->get()
            ->contains(fn (Message $message): bool => trim((string) $message->body) === trim($text)
                || app(SplitMessage::class)->startsWith($message, $text));
    }

    /**
     * Whether the question about a send that got no answer may be asked at all.
     *
     * @param  Closure(): bool  $mayRead
     */
    public function mayRepeat(?Model $participant, mixed $text, mixed $seconds, Closure $mayRead): bool
    {
        return is_string($text) && is_int($seconds) && $seconds >= 0 && $participant && $mayRead();
    }
}
