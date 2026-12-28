<?php

namespace Wirechat\Wirechat\Panel\Concerns;

use Closure;

/**
 * Group rooms that ask for a password on joining through an invite link. Off by default.
 *
 * @method mixed evaluate(mixed $value, array $data = [], array $namedInjections = [])
 */
trait HasGroupPasswords
{
    protected bool|Closure $hasGroupPasswords = false;

    /** Turning it off hides the setup only: passwords already set are still asked for. */
    public function groupPasswords(bool|Closure $condition = true): static
    {
        $this->hasGroupPasswords = $condition;

        return $this;
    }

    public function hasGroupPasswords(): bool
    {
        return (bool) $this->evaluate($this->hasGroupPasswords);
    }
}
