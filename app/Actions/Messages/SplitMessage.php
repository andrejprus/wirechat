<?php

namespace Wirechat\Wirechat\Actions\Messages;

use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Support\Mentions;
use Wirechat\Wirechat\Support\MessageSplitter;

/**
 * A text longer than one message is sent as several. `meta.split` of each names its
 * place among them; the first also keeps a keyed hash of the whole text, by which a
 * draft whose send got no answer is found again.
 */
class SplitMessage
{
    /** The longest text the composer may send. */
    public function maxLength(Panel $panel): int
    {
        return $panel->getMaxMessageLength() * ($panel->hasMessageSplitting() ? $panel->getMaxMessageParts() : 1);
    }

    /**
     * The messages a text makes, or null when there are too many.
     *
     * @param  mixed  $mentionIds  participants the browser picked, whose names are not cut apart
     * @return list<string>|null
     */
    public function handle(Panel $panel, Conversation $conversation, string $body, mixed $mentionIds): ?array
    {
        if (! $panel->hasMessageSplitting()) {
            return [$body];
        }

        return MessageSplitter::split(
            $body,
            $panel->getMaxMessageLength(),
            $panel->getMaxMessageParts(),
            array_column(Mentions::resolve($conversation, $mentionIds, $body), 'label'),
        );
    }

    /**
     * The `meta` of one of the messages. The first one names everybody the text
     * mentions, as it alone is announced: a muted chat is still heard of by whom a
     * later part mentions.
     *
     * @param  list<string>  $texts
     * @param  array<string, mixed>  $mentions  the `mentions` entry of the whole text, or nothing
     * @return array<string, mixed>
     */
    public function meta(array $texts, int $index, array $mentions, string $body): array
    {
        if (count($texts) === 1) {
            return $mentions;
        }

        $split = ['part' => $index + 1, 'of' => count($texts)];

        if ($index === 0) {
            return $mentions + ['split' => $split + ['hash' => $this->wholeTextHash($body)]];
        }

        $own = Mentions::present($mentions['mentions'] ?? [], $texts[$index]);

        return ['split' => $split] + ($own === [] ? [] : ['mentions' => $own]);
    }

    /** Whether the message starts the parts this whole text was sent as. */
    public function startsWith(Message $message, string $text): bool
    {
        $hash = data_get($message->meta, 'split.hash');

        return is_string($hash) && hash_equals($hash, $this->wholeTextHash($text));
    }

    public function tooLong(Panel $panel): string
    {
        return (string) trans('wirechat::splitting.too_long', ['max' => $panel->getMaxMessageParts()]);
    }

    /** @return array<string, string> */
    public function validationMessages(Panel $panel): array
    {
        return $panel->hasMessageSplitting() ? ['body.max' => $this->tooLong($panel)] : [];
    }

    /** Keyed, as message bodies may be stored encrypted. */
    private function wholeTextHash(string $text): string
    {
        return hash_hmac('sha256', trim($text), (string) config('app.key'));
    }
}
