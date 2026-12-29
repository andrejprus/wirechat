<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Queries\ChangeDigest;
use Wirechat\Wirechat\Ui\Presenters\ChangeCheckPresenter;

/**
 * The open chat and the chat list ask whether what they show has changed while
 * no live connection tells them: always on a panel without broadcasting, and
 * else while the socket is down or a channel is not joined, with a slow look
 * while all is well. The view puts the address, the digest of the first render
 * and the channels the component hears from onto its root.
 */
trait ChecksForChanges
{
    /** What the mounting request read. Later requests have none. */
    private ?string $mountedDigest = null;

    /** Where the page asks. */
    protected function changesUrl(?Conversation $conversation = null): ?string
    {
        return app(ChangeCheckPresenter::class)->url($this->panel(), $conversation);
    }

    /** The private channels the component hears from, separated by spaces; none without broadcasting. */
    protected function changesChannels(?Conversation $conversation = null): string
    {
        return app(ChangeCheckPresenter::class)->channels($this->panel(), auth()->user(), $conversation);
    }

    /** Called before the content is read, so that nothing arriving meanwhile counts as shown. */
    protected function noteMountedDigest(?Conversation $conversation = null): void
    {
        $panel = $this->panel();
        $viewer = auth()->user();

        if ($panel === null || ! $viewer instanceof Model) {
            return;
        }

        $changes = new ChangeDigest($panel, $viewer);
        $this->mountedDigest = $conversation === null ? $changes->ofList() : $changes->ofChat($conversation);
    }
}
