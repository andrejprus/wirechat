<?php

namespace Wirechat\Wirechat\Ui\Presenters;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Wirechat\Wirechat\Events\NotifyParticipant;
use Wirechat\Wirechat\Events\PresenceChanged;
use Wirechat\Wirechat\Events\ReceiptsChanged;
use Wirechat\Wirechat\Events\TypingChanged;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\Presence;

/**
 * What a page needs to tell that the viewer is there and to hear who else is:
 * the addresses, the viewer's channel, the event names and the sentences.
 */
class PresencePresenter
{
    /** @return array<string, mixed>|null null where the panel shows no presence */
    public function present(?Panel $panel, Model|Authenticatable|null $viewer): ?array
    {
        if ($panel === null || $viewer === null || ! $panel->hasPresence()
            || ! Route::has("wirechat.presence.{$panel->getId()}.beat")) {
            return null;
        }

        $listening = $panel->hasBroadcasting();
        $many = [];
        if ($listening) {
            foreach (range(2, 30) as $count) {
                $many[$count] = trans_choice('wirechat::presence.many', $count, ['count' => $count]);
            }
        }

        return [
            'beat' => route("wirechat.presence.{$panel->getId()}.beat", [], false),
            'typing' => route("wirechat.presence.{$panel->getId()}.typing", [], false),
            'token' => csrf_token(),
            'sharesActivity' => Wirechat::settings($viewer)->typing_indicator_enabled,
            'channel' => $listening ? app(Presence::class)->channel($panel, $viewer) : null,
            'events' => ['typing' => '.'.TypingChanged::class, 'presence' => '.'.PresenceChanged::class,
                'receipts' => '.'.ReceiptsChanged::class, 'message' => '.'.NotifyParticipant::class],
            'actions' => $listening ? __('wirechat::presence.actions') : [],
            'named' => $listening ? __('wirechat::presence.named') : [],
            'many' => $many,
        ];
    }
}
