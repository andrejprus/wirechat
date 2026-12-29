<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Queries\ChangeDigest;

/**
 * A panel without broadcasting hears of nothing, so its open chat and chat list
 * ask every few seconds whether what they show has changed. The view puts the
 * address and the digest of the first render on its root. With broadcasting
 * neither is there, and nothing asks.
 */
trait ChecksForChanges
{
    /** What the mounting request read. Later requests have none. */
    private ?string $mountedDigest = null;

    /** Where the page asks, or null when broadcasting tells it. */
    protected function changesUrl(?Conversation $conversation = null): ?string
    {
        $panel = $this->panel();

        if ($panel === null || $panel->hasBroadcasting() || ! Route::has($route = "wirechat.changes.{$panel->getId()}")) {
            return null;
        }

        return route($route, $conversation === null ? [] : ['conversation' => $conversation->getKey()], false);
    }

    /** Called before the content is read, so that nothing arriving meanwhile counts as shown. */
    protected function noteMountedDigest(?Conversation $conversation = null): void
    {
        $panel = $this->panel();
        $viewer = auth()->user();

        if ($panel === null || $panel->hasBroadcasting() || ! $viewer instanceof Model) {
            return;
        }

        $changes = new ChangeDigest($panel, $viewer);
        $this->mountedDigest = $conversation === null ? $changes->ofList() : $changes->ofChat($conversation);
    }
}
