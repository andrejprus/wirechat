<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Wirechat\Wirechat\Services\ChatLocks;

/** The entry of a chat's PIN, with its count of wrong entries. */
trait ChecksChatPin
{
    protected function passesPin(object $lock, mixed $pin, string $field): bool
    {
        if (! $this->wellFormedPin($pin, $field)) {
            return false;
        }

        ['ok' => $ok, 'wait' => $wait] = app(ChatLocks::class)->attempt($lock, $pin);

        if (! $ok) {
            $this->addError($field, $wait > 0
                ? __('wirechat::chat_lock.wait', ['seconds' => $wait])
                : __('wirechat::chat_lock.wrong'));
        }

        return $ok;
    }

    /**
     * Refuses what cannot be a PIN. It counts no wrong entry.
     *
     * @phpstan-assert-if-true string $pin
     */
    private function wellFormedPin(mixed $pin, string $field): bool
    {
        if (is_string($pin) && preg_match(ChatLocks::PIN_PATTERN, $pin) === 1) {
            return true;
        }

        $this->addError($field, __('wirechat::chat_lock.digits'));

        return false;
    }
}
