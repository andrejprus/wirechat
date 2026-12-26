<?php

namespace Wirechat\Wirechat\Traits;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Action;

/**
 * Trait Actionable
 */
trait Actor
{
    /**
     * ----------------------------------------
     * ----------------------------------------
     * Actions - that were performed by this model
     * --------------------------------------------
     *
     * @return MorphMany<Action, $this>
     */
    public function performedActions()
    {
        return $this->morphMany(Wirechat::actionModelClass(), 'actor', 'actor_type', 'actor_id', 'id');
    }
}
