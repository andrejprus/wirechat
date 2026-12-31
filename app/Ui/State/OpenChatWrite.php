<?php

namespace Wirechat\Wirechat\Ui\State;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Actions\Messages\AnnounceMessage;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\OpenChat;
use Wirechat\Wirechat\Services\Posting;

/**
 * An open chat that a write of its Vue screen acts on, once every guard of its
 * window has passed, and what the actions ask of the screen that calls them.
 */
final readonly class OpenChatWrite
{
    private function __construct(
        public Panel $panel,
        public Model $viewer,
        public Conversation $conversation,
        public ?Participant $participant,
        public mixed $receiver,
    ) {}

    /**
     * The guards of every read of the chat, ChatState::open(), and who is in it.
     *
     * @return self|string the page of a secret chat, where nothing is written here
     */
    public static function of(Panel $panel, Model $viewer, string $id): self|string
    {
        [$conversation, $page] = app(ChatState::class)->open($panel, $viewer, $id);

        if ($page !== null) {
            return $page;
        }

        $members = app(OpenChat::class)->members($panel, $viewer, $conversation, shipped: true);

        return new self($panel, $viewer, $conversation, $members['participant'], $members['receiver']);
    }

    public function peerAccepts(): bool
    {
        return app(Posting::class)->peerAccepts($this->viewer, $this->conversation, $this->receiver);
    }

    public function mayPost(?Participant $participant): bool
    {
        return app(Posting::class)->allows(
            $this->panel, $this->viewer, $this->conversation, $participant, $this->receiver, $this->peerAccepts(...),
        );
    }

    /** Counts one write against the account's minute, as the Livewire chat does. */
    public function limit(): void
    {
        app(Posting::class)->countAgainstLimit($this->viewer);
    }

    /**
     * Tells the others of a stored message.
     *
     * @param  Participant  $sender  as the guards of the send read it
     * @return Closure(Message): void
     */
    public function announcer(Participant $sender): Closure
    {
        return fn (Message $message) => app(AnnounceMessage::class)
            ->ownMessage($this->conversation, $message, $this->panel->getId(), $sender);
    }
}
