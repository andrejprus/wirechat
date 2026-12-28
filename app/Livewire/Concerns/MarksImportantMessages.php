<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Wirechat\Wirechat\Services\ImportantMessages;

/**
 * Marking messages as important in the chat component. The mark is private:
 * nothing is broadcast, notified or written into the history.
 */
trait MarksImportantMessages
{
    use SendsToasts;

    public function markImportant(string $id): void
    {
        $this->setImportant($id, true);
    }

    public function unmarkImportant(string $id): void
    {
        $this->setImportant($id, false);
    }

    private function setImportant(string $id, bool $important): void
    {
        abort_unless($this->panel()->hasImportantMessages(), 403);

        $message = $this->resolveActionableMessage($id);
        $participant = $this->conversation->participant($this->auth);

        abort_unless($participant !== null && ! isset($message->meta['service']), 403);

        $this->rateLimit();

        $marks = app(ImportantMessages::class);
        $important ? $marks->mark($participant, $message) : $marks->unmark($participant, $message);
        $this->notifyDone(__($important ? 'wirechat::toasts.marked_important' : 'wirechat::toasts.unmarked_important'), key: 'important');
    }
}
