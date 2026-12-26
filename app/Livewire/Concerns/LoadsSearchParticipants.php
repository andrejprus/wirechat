<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Support\MorphPairs;

/**
 * Reads the participants behind a page of search results in one query.
 *
 * For components with a `$conversation` property.
 */
trait LoadsSearchParticipants
{
    /**
     * @param  Collection<int, Model>  $models
     * @param  bool  $withoutGlobalScopes  Include people who left or were removed, with their actions.
     * @return EloquentCollection<int, Participant>
     */
    protected function participantsOf(Collection $models, bool $withoutGlobalScopes = false): EloquentCollection
    {
        if ($models->isEmpty()) {
            return new EloquentCollection;
        }

        $query = $this->conversation->participants();
        MorphPairs::constrain($query, $models, 'participantable');

        if ($withoutGlobalScopes) {
            $query->withoutGlobalScopes()->with('actions');
        }

        /** @var EloquentCollection<int, Participant> $participants */
        $participants = $query->get();

        return $participants;
    }

    protected function participantKey(string $type, int|string $id): string
    {
        return $type.'|'.$id;
    }
}
