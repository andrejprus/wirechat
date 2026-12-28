<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Wirechat\Wirechat\Support\Enums\ToastType;

/**
 * The one way to say that something was saved or applied: a short message at the
 * top of the screen that leaves by itself, drawn by x-wirechat::toast.
 */
trait SendsToasts
{
    /**
     * Send it once, after the change is written. The texts are translated already;
     * they are shown as text, never as markup. A later toast of the same key takes
     * the earlier one's place, so that opposite actions do not stand side by side.
     */
    protected function notifyDone(string $message, ?string $title = null, ?string $emoji = null, ToastType $type = ToastType::Success, ?string $key = null): void
    {
        $this->dispatch('wirechat-toast', type: $type->value, message: $message, title: $title, emoji: $emoji, key: $key);
    }
}
