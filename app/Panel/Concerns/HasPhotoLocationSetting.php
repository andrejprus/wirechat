<?php

namespace Wirechat\Wirechat\Panel\Concerns;

use Closure;

trait HasPhotoLocationSetting
{
    protected bool|Closure $hasPhotoLocationSetting = false;

    /**
     * Lets people choose whether the photos they send keep the place they were
     * taken. It is removed unless they say otherwise; then a photo is uploaded
     * and stored as it is, without compression. Once one panel offers the choice,
     * it holds in every panel.
     */
    public function photoLocationSetting(bool|Closure $condition = true): static
    {
        $this->hasPhotoLocationSetting = $condition;

        return $this;
    }

    public function hasPhotoLocationSetting(): bool
    {
        return (bool) $this->evaluate($this->hasPhotoLocationSetting);
    }
}
