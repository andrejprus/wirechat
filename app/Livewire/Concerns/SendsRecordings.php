<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Wirechat\Wirechat\Actions\Messages\SendRecording;
use Wirechat\Wirechat\Enums\WriteState;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Support\Enums\ToastType;

/** Voice and video messages, sent apart from the draft. */
trait SendsRecordings
{
    /**
     * Send the uploaded recording as a voice message. The typed draft and the
     * selected files stay as they are. The token identifies the recording, so
     * that a repeated request cannot send it twice.
     */
    public function sendVoiceMessage(mixed $duration = null, mixed $token = null): bool
    {
        return $this->sendRecording('voice', $duration, $token);
    }

    public function sendVideoMessage(mixed $duration = null, mixed $token = null): bool
    {
        return $this->sendRecording('video_message', $duration, $token);
    }

    private function sendRecording(string $kind, mixed $duration, mixed $token): bool
    {
        $action = app(SendRecording::class);

        // Before anything could refuse it: what is stored already was accepted.
        if ($action->isStored($this->authParticipant, $token, fn (): bool => $this->canStillRead())) {
            return $this->showStoredRecording();
        }

        $this->authorizeSend();

        $written = $action->handle(
            $this->panel(), $this->auth, $this->conversation, $this->receiver, $this->authParticipant,
            $kind, $duration, $token, $this->recording, $this->composition(),
            limit: function (): void {
                $this->rateLimit();
                $this->resetErrorBag('recording');
            },
            announce: fn (Message $message) => $this->dispatchMessageCreatedEvent($message),
            stored: fn (array $messages) => $this->pushMessages($messages),
        );

        switch ($written->state) {
            case WriteState::Repeated:
                return $this->showStoredRecording();
            case WriteState::Invalid:
                $this->addError('recording', (string) $written->warning);
                $this->dispatch('wirechat-toast', type: ToastType::Warning->value, message: $written->warning);

                return false;
            case WriteState::Full:
                $this->dispatch('wirechat-toast', type: ToastType::Warning->value, message: $written->warning);

                return false;
            case WriteState::Incomplete:
                $this->notifyIncompleteAction();

                return false;
            default:
                $this->finishRecording();

                return true;
        }
    }

    private function showStoredRecording(): bool
    {
        $this->reloadLoadedWindow();
        $this->finishRecording();

        return true;
    }

    private function finishRecording(): void
    {
        $this->refreshConversationList(rowsOnly: true);
        $this->reset('recording');
        $this->resetErrorBag('recording');
        $this->dispatch('scroll-bottom');
        $this->removeReply();
    }
}
