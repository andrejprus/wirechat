<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Livewire\Attributes\Renderless;
use Wirechat\Wirechat\Services\MessageReceipts;

/** "Read: today at 14:05" in the menu of one's own message, and who has seen it in a group. */
trait ShowsReadTimes
{
    /**
     * @return array{group: bool, readers: list<array{name: string, avatar: ?string, at: ?string}>}
     */
    #[Renderless]
    public function readInfo(string $id): array
    {
        abort_unless($this->panel()->hasMessageReadTimes(), 403);

        return app(MessageReceipts::class)->seenBy($this->conversation, $this->auth, $this->resolveActionableMessage($id));
    }
}
