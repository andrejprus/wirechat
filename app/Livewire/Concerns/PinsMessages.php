<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Actions\Messages\PinMessages;
use Wirechat\Wirechat\Enums\WriteState;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Ui\Presenters\PinnedMessagesPresenter;

/**
 * Pinning in the chat component.
 *
 * @property-read array{all: list<int>, mine: list<int>, forAll: bool} $pinState
 * @property-read EloquentCollection<int, Message> $pinnedMessages
 */
trait PinsMessages
{
    use SendsToasts;

    /** Which pin the bar shows: each press on it moves to an older one. */
    #[Locked]
    public int $pinIndex = 0;

    /**
     * The pins the bar showed last: a change to one of them must redraw it.
     *
     * @var list<int>
     */
    #[Locked]
    public array $shownPins = [];

    public function jumpToPinned(int $messageId): void
    {
        // The line "pinned a message" outlives its original.
        if (! $this->conversation->messages()->whereKey($messageId)->exists()) {
            $this->skipRender();

            return;
        }

        $this->jumpToMessage($messageId);
    }

    public function showNextPin(): void
    {
        $pins = $this->pinnedMessages;
        if ($pins->isEmpty()) {
            return;
        }

        $current = $this->pinIndex % $pins->count();
        $this->pinIndex = ($current + 1) % $pins->count();
        $this->jumpToMessage((int) $pins[$current]->getKey());
    }

    /**
     * @return array{all: list<int>, mine: list<int>, forAll: bool}
     */
    #[Computed]
    public function pinState(): array
    {
        if ($this->conversationUnavailable) {
            return ['all' => [], 'mine' => [], 'forAll' => false];
        }

        return app(PinnedMessagesPresenter::class)->state($this->panel(), $this->auth, $this->conversation);
    }

    /** @return EloquentCollection<int, Message> */
    #[Computed]
    public function pinnedMessages(): EloquentCollection
    {
        $pins = app(PinnedMessagesPresenter::class)->messages($this->conversation, $this->pinState);
        // A newer pin, also one somebody else set, comes to the front of the bar.
        if ($pins->isNotEmpty() && ! in_array($pins->first()->getKey(), $this->shownPins, true)) {
            $this->pinIndex = 0;
        }
        $this->shownPins = $pins->modelKeys();

        return $pins;
    }

    public function pinMessage(string $id, bool $forAll = true): void
    {
        $written = app(PinMessages::class)->pin(
            $this->panel(), $this->auth, $this->conversation, $id, $forAll,
            fn (Participant $participant): bool => $this->canPostMessages($participant),
            fn () => $this->rateLimit(),
            fn () => $this->forgetPins(),
            fn (Message $line) => $this->pushMessages([$line]),
        );

        if ($written->state === WriteState::Done) {
            $this->notifyDone(__('wirechat::toasts.message_pinned'), key: 'pin');
        }
    }

    public function unpinMessage(string $id): void
    {
        $written = app(PinMessages::class)->unpin(
            $this->panel(), $this->auth, $this->conversation, $id, fn () => $this->rateLimit(), fn () => $this->forgetPins(),
        );

        if ($written->state === WriteState::Done) {
            $this->notifyDone(__('wirechat::toasts.message_unpinned'), key: 'pin');
        }
    }

    public function unpinAllMessages(): void
    {
        $written = app(PinMessages::class)->unpinAll(
            $this->panel(), $this->auth, $this->conversation, fn () => $this->rateLimit(), fn () => $this->forgetPins(),
        );

        if ($written->state === WriteState::Done) {
            $this->notifyDone(__('wirechat::toasts.messages_unpinned'), key: 'pin');
        }
    }

    /** The bar is read again and starts at its newest pin. */
    private function forgetPins(): void
    {
        unset($this->pinState, $this->pinnedMessages);
        $this->pinIndex = 0;
    }
}
