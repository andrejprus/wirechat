<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Wirechat\Wirechat\Services\ChatLocks;

/** The entry of a chat's PIN, with its count of wrong entries. */
trait ChecksChatPin
{
    protected function passesPin(object $lock, mixed $pin, string $field): bool
    {
        $refusal = app(ChatLocks::class)->refusal($lock, $pin);

        if ($refusal !== null) {
            $this->addError($field, $refusal);
        }

        return $refusal === null;
    }

    /**
     * Refuses what cannot be a PIN. It counts no wrong entry.
     *
     * @phpstan-assert-if-true string $pin
     */
    private function wellFormedPin(mixed $pin, string $field): bool
    {
        if (app(ChatLocks::class)->isPin($pin)) {
            return true;
        }

        $this->addError($field, __('wirechat::chat_lock.digits'));

        return false;
    }
}
