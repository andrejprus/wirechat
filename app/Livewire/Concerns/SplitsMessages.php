<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Wirechat\Wirechat\Events\MessageCreated;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Support\Mentions;
use Wirechat\Wirechat\Support\MessageDelivery;
use Wirechat\Wirechat\Support\MessageSplitter;

/**
 * A text longer than one message is sent as several. `meta.split` of each names its
 * place among them; the first also keeps a keyed hash of the whole text, by which a
 * draft whose send got no answer is found again.
 */
trait SplitsMessages
{
    /** The longest text the composer may send. */
    private function composedMaxLength(): int
    {
        $panel = $this->panel();

        return $panel->getMaxMessageLength() * ($panel->hasMessageSplitting() ? $panel->getMaxMessageParts() : 1);
    }

    /** @return list<string>|null the messages the draft makes, or null when there are too many */
    private function textsToSend(): ?array
    {
        $panel = $this->panel();

        if (! $panel->hasMessageSplitting()) {
            return [(string) $this->body];
        }

        return MessageSplitter::split(
            (string) $this->body,
            $panel->getMaxMessageLength(),
            $panel->getMaxMessageParts(),
            array_column($this->mentionsForSend()['mentions'] ?? [], 'label'),
        );
    }

    /**
     * The first message names everybody the text mentions, as it alone is announced:
     * a muted chat is still heard of by whom a later part mentions.
     *
     * @param  list<string>  $texts
     * @param  array<string, mixed>  $mentions
     * @return array<string, mixed>
     */
    private function textMeta(array $texts, int $index, array $mentions): array
    {
        if (count($texts) === 1) {
            return $mentions;
        }

        $split = ['part' => $index + 1, 'of' => count($texts)];

        if ($index === 0) {
            return $mentions + ['split' => $split + ['hash' => $this->wholeTextHash((string) $this->body)]];
        }

        $own = Mentions::present($mentions['mentions'] ?? [], $texts[$index]);

        return ['split' => $split] + ($own === [] ? [] : ['mentions' => $own]);
    }

    private function isFirstPartOf(Message $message, string $text): bool
    {
        $hash = data_get($message->meta, 'split.hash');

        return is_string($hash) && hash_equals($hash, $this->wholeTextHash($text));
    }

    /** Keyed, as message bodies may be stored encrypted. */
    private function wholeTextHash(string $text): string
    {
        return hash_hmac('sha256', trim($text), (string) config('app.key'));
    }

    private function tooLongMessage(): string
    {
        return trans('wirechat::splitting.too_long', ['max' => $this->panel()->getMaxMessageParts()]);
    }

    /** @return array<string, string> */
    private function splittingValidationMessages(): array
    {
        return $this->panel()->hasMessageSplitting() ? ['body.max' => $this->tooLongMessage()] : [];
    }

    /** The further parts reach the open chats; the first one has already notified. */
    private function broadcastFurtherPart(Message $message): void
    {
        if ($this->conversation->isSelf()) {
            return;
        }

        try {
            broadcast(new MessageCreated($message, $this->panel()->getId()))->toOthers();
        } catch (\Throwable $failure) {
            MessageDelivery::reportFailure(MessageCreated::class, $failure);
        }
    }
}
