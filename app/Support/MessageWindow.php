<?php

namespace Wirechat\Wirechat\Support;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Livewire\Wireable;

/**
 * Livewire's Eloquent collections restore models without their visibility
 * scopes. Carry only the keys until Chat has authorized the conversation.
 * The view and component actions still receive the original day buckets.
 *
 * @internal
 */
final class MessageWindow extends Collection implements Wireable
{
    #[\Override]
    public function toLivewire(): array
    {
        return $this->map(static fn (EloquentCollection $day) => $day->modelKeys())->all();
    }

    #[\Override]
    public static function fromLivewire($value): self
    {
        return new self($value);
    }
}
