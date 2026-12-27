<?php

namespace Wirechat\Wirechat\Panel\Concerns;

use Closure;

trait HasPrivacySettings
{
    protected bool|Closure $hasPrivacySettings = false;

    /**
     * Blocked users, and who may message, send voice and video messages or add
     * to groups. Once one panel offers them, they are enforced in every panel.
     */
    public function privacySettings(bool|Closure $condition = true): static
    {
        $this->hasPrivacySettings = $condition;

        return $this;
    }

    public function hasPrivacySettings(): bool
    {
        return (bool) $this->evaluate($this->hasPrivacySettings);
    }
}
