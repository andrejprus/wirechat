<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Wirechat\Wirechat\Services\Presence;
use Wirechat\Wirechat\Services\Statuses;

/** "online", "last seen" and the text status of the people a list shows. */
trait ShowsPresence
{
    /**
     * @param  iterable<mixed>  $people
     * @return array<string, array{text: string, emoji: ?string, ends: ?int}> keyed by PresenceAudience::key()
     */
    protected function textStatuses(iterable $people): array
    {
        $viewer = auth()->user();

        return $viewer !== null && $this->panel()->hasStatuses() ? app(Statuses::class)->forPeople($viewer, $people) : [];
    }

    /**
     * @param  iterable<mixed>  $people
     * @return array<string, array{online: bool, text: string}> keyed by PresenceAudience::key()
     */
    protected function presenceStatuses(iterable $people): array
    {
        $viewer = auth()->user();

        if ($viewer === null || ! $this->panel()->hasPresence()) {
            return [];
        }

        // The browser's zone, as its last heartbeat reported it.
        $timezone = session(Presence::TIMEZONE_KEY);

        return app(Presence::class)->forPeople($viewer, $people, is_string($timezone) ? $timezone : (string) config('app.timezone', 'UTC'));
    }
}
