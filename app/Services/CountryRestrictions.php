<?php

namespace Wirechat\Wirechat\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelRegistry;
use Wirechat\Wirechat\Support\Countries;

/** Who may enter a group that is limited to chosen countries. */
class CountryRestrictions
{
    /**
     * A group belongs to no panel, so a request without a current one (an
     * administrator's page, a job, the console) still has to be checked.
     */
    private function panel(): ?Panel
    {
        $registry = app(PanelRegistry::class);

        foreach ([$registry->getCurrent(), ...array_values($registry->all())] as $panel) {
            if ($panel?->hasCountryRestrictions()) {
                return $panel;
            }
        }

        return null;
    }

    public function enabled(): bool
    {
        return $this->panel() !== null;
    }

    public function countryOf(Model|Authenticatable $participant): ?string
    {
        return $this->panel()?->participantCountry($participant);
    }

    /** @param  list<string>  $countries */
    public function allowedIn(array $countries, Model|Authenticatable $participant): bool
    {
        $panel = $countries === [] ? null : $this->panel();

        return $panel === null || in_array($panel->participantCountry($participant), $countries, true);
    }

    public function admits(?Group $group, Model|Authenticatable $participant): bool
    {
        return $group === null || $this->allowedIn($group->allowedCountries(), $participant);
    }

    /**
     * Why someone cannot enter. Others never learn which country a person has,
     * or whether they have one.
     */
    public function refusal(Model|Authenticatable $participant): string
    {
        $viewer = auth()->user();

        if ($viewer instanceof Model && $participant instanceof Model && $viewer->is($participant)) {
            return __('wirechat::countries.'.($this->countryOf($participant) === null ? 'own_unset' : 'own_refused'));
        }

        return __('wirechat::countries.member_refused', [
            'member' => data_get($participant, 'wirechat_name', __('wirechat::chat.labels.user')),
        ]);
    }

    public function ensureAdmits(?Group $group, Model|Authenticatable $participant): void
    {
        abort_unless($this->admits($group, $participant), 403, $this->refusal($participant));
    }

    /** What is wrong with a list whose author has to be able to enter, or null. */
    public function problemForAuthor(array $countries, Model|Authenticatable $author): ?string
    {
        if ($this->allowedIn($countries, $author)) {
            return null;
        }

        $own = $this->countryOf($author);

        return $own === null
            ? __('wirechat::countries.creator_unset')
            : __('wirechat::countries.creator_missing', ['country' => Countries::name($own)]);
    }
}
