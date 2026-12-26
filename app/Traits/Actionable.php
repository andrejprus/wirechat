<?php

namespace Wirechat\Wirechat\Traits;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Action;

/**
 * Trait Actionable
 */
trait Actionable
{
    /**
     * Actions - that were performed on this model
     *
     * @return MorphMany<Action, $this>
     */
    public function actions(): MorphMany
    {
        return $this->morphMany(Wirechat::actionModelClass(), 'actionable', 'actionable_type', 'actionable_id', 'id');
    }
}
