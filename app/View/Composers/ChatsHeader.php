<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Livewire\Chats\Chats;

/**
 * livewire.chats.partials.header.
 */
class ChatsHeader extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $component = $this->renderedBy($component, Chats::class);
        $panel = $component->panel();

        $hasSettings = $panel->hasSettings();
        $hasMessageRequests = $panel->hasMessageRequests();
        $canCreateGroups = $panel->hasGroups() && $panel->hasCreateGroupAction() && auth()->user()?->canCreateGroups();

        return [
            'hasSettings' => $hasSettings,
            'hasMessageRequests' => $hasMessageRequests,
            'pendingMessageRequestsCount' => $hasMessageRequests ? $component->pendingMessageRequestsCount() : 0,
            'canCreateGroups' => $canCreateGroups,
            'hasHeaderMenuActions' => $hasSettings || $hasMessageRequests || $canCreateGroups,
            'homeUrl' => $panel->getHomeUrl(),
        ];
    }
}
