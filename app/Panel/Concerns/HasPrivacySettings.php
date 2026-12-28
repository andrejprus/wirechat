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

    protected bool|Closure $hasProfilePrivacy = false;

    /**
     * Adds "Who can see my profile" to the privacy settings: everybody, or
     * confirmed friends only (see Services\Friends).
     */
    public function profilePrivacy(bool|Closure $condition = true): static
    {
        $this->hasProfilePrivacy = $condition;

        return $this;
    }

    public function hasProfilePrivacy(): bool
    {
        return (bool) $this->evaluate($this->hasProfilePrivacy);
    }

    protected bool|Closure $hasMaritalStatusPrivacy = false;

    /**
     * Adds "Who can see my marital status" to the privacy settings, for an
     * application that stores one. Confirmed friends only, unless changed.
     */
    public function maritalStatusPrivacy(bool|Closure $condition = true): static
    {
        $this->hasMaritalStatusPrivacy = $condition;

        return $this;
    }

    public function hasMaritalStatusPrivacy(): bool
    {
        return (bool) $this->evaluate($this->hasMaritalStatusPrivacy);
    }
}
