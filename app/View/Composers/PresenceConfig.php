<?php

namespace Wirechat\Wirechat\View\Composers;

use Illuminate\Support\Facades\Route;
use Livewire\Component;
use Wirechat\Wirechat\Events\NotifyParticipant;
use Wirechat\Wirechat\Events\PresenceChanged;
use Wirechat\Wirechat\Events\ReceiptsChanged;
use Wirechat\Wirechat\Events\TypingChanged;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Services\Presence;

/**
 * The presence owner supplies the shared configuration once. Activity in
 * the composer only needs its conversation id.
 */
class PresenceConfig extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $panel = $component !== null && method_exists($component, 'panel') ? $component->panel() : null;
        $user = auth()->user();

        if ($panel === null || $user === null || ! $panel->hasPresence()
            || ! Route::has("wirechat.presence.{$panel->getId()}.beat")) {
            return ['presence' => null];
        }

        $listening = $panel->hasBroadcasting();
        $many = [];
        if ($listening) {
            foreach (range(2, 30) as $count) {
                $many[$count] = trans_choice('wirechat::presence.many', $count, ['count' => $count]);
            }
        }

        return ['presence' => [
            'beat' => route("wirechat.presence.{$panel->getId()}.beat", [], false),
            'typing' => route("wirechat.presence.{$panel->getId()}.typing", [], false),
            'token' => csrf_token(),
            'sharesActivity' => Wirechat::settings($user)->typing_indicator_enabled,
            'channel' => $listening ? app(Presence::class)->channel($panel, $user) : null,
            'events' => ['typing' => '.'.TypingChanged::class, 'presence' => '.'.PresenceChanged::class,
                'receipts' => '.'.ReceiptsChanged::class, 'message' => '.'.NotifyParticipant::class],
            'actions' => $listening ? __('wirechat::presence.actions') : [],
            'named' => $listening ? __('wirechat::presence.named') : [],
            'many' => $many,
        ]];
    }
}
