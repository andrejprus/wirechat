<?php

namespace Wirechat\Wirechat\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/** A row kept per privacy setting. */
trait HasSetting
{
    public function scopeForSetting(Builder $query, string $setting): void
    {
        $query->where('setting', $setting);
    }
}
