<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Enums\MessageType;
use Wirechat\Wirechat\Events\MessageCreated;
use Wirechat\Wirechat\Events\PinsUpdated;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Jobs\NotifyParticipants;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Services\Pins;
use Wirechat\Wirechat\Support\MessageDelivery;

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
        if (! $this->panel()->hasMessagePinning() || $this->conversationUnavailable) {
            return ['all' => [], 'mine' => [], 'forAll' => false];
        }

        $participant = $this->conversation->participant($this->auth);

        return app(Pins::class)->ids($this->conversation, $participant)
            + ['forAll' => app(Pins::class)->mayPinForAll($this->auth, $this->conversation, $participant)];
    }

    /** @return EloquentCollection<int, Message> */
    #[Computed]
    public function pinnedMessages(): EloquentCollection
    {
        $state = $this->pinState;

        $pins = app(Pins::class)->messages($this->conversation, array_values(array_unique([...$state['all'], ...$state['mine']])));
        // A newer pin, also one somebody else set, comes to the front of the bar.
        if ($pins->isNotEmpty() && ! in_array($pins->first()->getKey(), $this->shownPins, true)) {
            $this->pinIndex = 0;
        }
        $this->shownPins = $pins->modelKeys();

        return $pins;
    }

    public function pinMessage(string $id, bool $forAll = true): void
    {
        [$message, $participant] = $this->resolvePinnable($id);

        abort_if($this->isServiceMessage($message), 403);

        $pins = app(Pins::class);
        if ($forAll) {
            abort_unless($pins->mayPinForAll($this->auth, $this->conversation, $participant), 403);
        } else {
            abort_if($this->conversation->isGroup(), 403);
        }

        $this->rateLimit();

        if (! $pins->pin($this->conversation, $message, $forAll ? null : (int) $participant->getKey())) {
            return;
        }

        unset($this->pinState, $this->pinnedMessages);
        $this->pinIndex = 0;

        if ($forAll) {
            $this->announcePins();
            // The line is a message in their name: whoever may not write pins without one.
            if (! $this->conversation->isSelf() && $this->canPostMessages($participant)) {
                $this->sendPinnedLine($participant, $message);
            }
        }
        $this->notifyDone(__('wirechat::toasts.message_pinned'), key: 'pin');
    }

    public function unpinMessage(string $id): void
    {
        [$message, $participant] = $this->resolvePinnable($id);
        $this->removePins($participant, [(int) $message->getKey()]);
    }

    public function unpinAllMessages(): void
    {
        abort_unless($this->panel()->hasMessagePinning(), 403);
        $participant = $this->conversation->participant($this->auth);
        abort_unless($participant !== null, 403);
        $this->removePins($participant, null);
    }

    /** @param list<int>|null $messages */
    private function removePins(Participant $participant, ?array $messages): void
    {
        $pins = app(Pins::class);
        $forAll = $pins->mayPinForAll($this->auth, $this->conversation, $participant);
        $this->rateLimit();

        if ($pins->unpin($this->conversation, $participant, $messages, $forAll) > 0) {
            unset($this->pinState, $this->pinnedMessages);
            $this->pinIndex = 0;
            $this->announcePins();
            $this->notifyDone(__($messages === null ? 'wirechat::toasts.messages_unpinned' : 'wirechat::toasts.message_unpinned'), key: 'pin');
        }
    }

    /** @return array{0: Message, 1: Participant} */
    private function resolvePinnable(string $id): array
    {
        abort_unless($this->panel()->hasMessagePinning(), 403);
        $message = $this->resolveActionableMessage($id);
        $participant = $this->conversation->participant($this->auth);
        abort_unless($participant !== null, 403);

        return [$message, $participant];
    }

    private function isServiceMessage(Message $message): bool
    {
        return isset($message->meta['service']);
    }

    private function announcePins(): void
    {
        if (! $this->panel()->hasBroadcasting() || $this->conversation->isSelf()) {
            return;
        }

        try {
            broadcast(new PinsUpdated($this->conversation->getKey(), $this->panel()->getId()))->toOthers();
        } catch (\Throwable $failure) {
            MessageDelivery::reportFailure(PinsUpdated::class, $failure);
        }
    }

    /** "X pinned a message", in the history. */
    private function sendPinnedLine(Participant $participant, Message $message): void
    {
        $line = Wirechat::messageModelClass()::create([
            'conversation_id' => $this->conversation->getKey(),
            'participant_id' => $participant->getKey(),
            'type' => MessageType::TEXT,
            'meta' => ['service' => ['pinned' => (int) $message->getKey()]],
        ]);

        $this->conversation->touch();
        $this->pushMessages([$line]);

        if ($this->panel()->hasBroadcasting()) {
            MessageDelivery::afterCommit($line, function () use ($line): void {
                try {
                    broadcast(new MessageCreated($line, $this->panel()->getId()))->toOthers();
                    // Updates the chat lists of people who have the chat closed.
                    NotifyParticipants::dispatch($this->conversation, $line, $this->panel()->getId());
                } catch (\Throwable $failure) {
                    MessageDelivery::reportFailure(MessageCreated::class, $failure);
                }
            });
        }
    }
}
