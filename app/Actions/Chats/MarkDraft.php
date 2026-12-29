<?php

namespace Wirechat\Wirechat\Actions\Chats;

use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Panel;

/**
 * Notes that a member has unsent text in a chat, never what it says: the text
 * stays in the browser. Such a chat is not archived for being inactive. The
 * caller has checked that the member may still view the chat and that no PIN
 * closes it.
 */
class MarkDraft
{
    /**
     * @param  ?Model  $participant  the viewer's own participant
     * @param  mixed  $drafted  as the browser sends it: anything but a boolean changes nothing
     */
    public function handle(Panel $panel, ?Model $participant, mixed $drafted): void
    {
        if (! is_bool($drafted) || ! $participant || ! $panel->hasChatArchive()) {
            return;
        }

        // Past the model: a draft is no change that others have to hear of.
        Wirechat::participantModelClass()::query()->whereKey($participant->getKey())
            ->toBase()->update(['drafted_at' => $drafted ? now() : null]);
    }
}
