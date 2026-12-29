<?php

namespace Wirechat\Wirechat\Ui\Presenters;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Support\ParticipantChannel;

/**
 * What the chat list, or an open chat, needs to hear that what it shows has
 * changed: the address of the change check and the private channels.
 */
class ChangeCheckPresenter
{
    /** Where the page asks; a conversation is named for an open chat. */
    public function url(?Panel $panel, ?Conversation $conversation = null): ?string
    {
        if ($panel === null || ! Route::has($route = "wirechat.changes.{$panel->getId()}")) {
            return null;
        }

        return route($route, $conversation === null ? [] : ['conversation' => $conversation->getKey()], false);
    }

    /** The private channels, separated by spaces; none without broadcasting. */
    public function channels(?Panel $panel, Model|Authenticatable|null $viewer, ?Conversation $conversation = null): string
    {
        if ($panel === null || ! $panel->hasBroadcasting() || ! $viewer instanceof Model) {
            return '';
        }

        $channels = [ParticipantChannel::for($panel->getId(), $viewer)];

        if ($conversation !== null) {
            $channels[] = "{$panel->getId()}.conversation.{$conversation->getKey()}";
        }

        return implode(' ', $channels);
    }
}
