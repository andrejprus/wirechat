<?php

namespace Wirechat\Wirechat\Panel\Concerns;

use Closure;

trait HasSecretChats
{
    protected bool|Closure $hasSecretChats = false;

    /** End-to-end encrypted direct chats, next to the ordinary ones. */
    public function secretChats(bool|Closure $condition = true): static
    {
        $this->hasSecretChats = $condition;

        return $this;
    }

    public function hasSecretChats(): bool
    {
        return (bool) $this->evaluate($this->hasSecretChats);
    }

    protected bool|Closure $hasSecretGroups = false;

    /** End-to-end encrypted groups. Only new ones: an existing group is never converted. */
    public function secretGroups(bool|Closure $condition = true): static
    {
        $this->hasSecretGroups = $condition;

        return $this;
    }

    public function hasSecretGroups(): bool
    {
        return $this->hasSecretChats() && (bool) $this->evaluate($this->hasSecretGroups);
    }
}
