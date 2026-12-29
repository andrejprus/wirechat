<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Services\AgeRestrictions;
use Wirechat\Wirechat\Services\CountryRestrictions;

trait ExplainsAdmissionRefusal
{
    /** Why the countries or the minimum age of the group keep a person out, or null. */
    private function admissionRefusal(?Group $group, Model $member): ?string
    {
        foreach ([app(CountryRestrictions::class), app(AgeRestrictions::class)] as $restrictions) {
            if (! $restrictions->admits($group, $member)) {
                return $restrictions->refusal($member);
            }
        }

        return null;
    }
}
