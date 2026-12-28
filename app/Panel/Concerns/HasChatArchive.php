<?php

namespace Wirechat\Wirechat\Panel\Concerns;

use Closure;

/**
 * Members may put chats away into an archive of their own. A new message brings
 * a chat back, unless the member muted it. Off by default.
 *
 * @method mixed evaluate(mixed $value, array $data = [], array $namedInjections = [])
 */
trait HasChatArchive
{
    protected bool|Closure $chatArchive = false;

    public function chatArchive(bool|Closure $condition = true): static
    {
        $this->chatArchive = $condition;

        return $this;
    }

    public function hasChatArchive(): bool
    {
        return (bool) $this->evaluate($this->chatArchive);
    }
}
