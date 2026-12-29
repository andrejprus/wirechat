<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Wirechat\Wirechat\Actions\Messages\MarkImportant;

/** Marking messages as important in the chat component. */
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
        app(MarkImportant::class)->handle(
            $this->panel(), $this->auth, $this->conversation, $id, $important, fn () => $this->rateLimit(),
        );

        $this->notifyDone(__($important ? 'wirechat::toasts.marked_important' : 'wirechat::toasts.unmarked_important'), key: 'important');
    }
}
