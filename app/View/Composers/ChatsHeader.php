<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Support\Access;

/**
 * livewire.chats.partials.header.
 */
class ChatsHeader extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $component = $this->renderedBy($component, Chats::class);
        $header = self::values($component);
        $component->headerSignature = self::signature($component, $header);

        return $header;
    }

    /** Compare visible controls on an independent page or search result. */
    public static function signature(Chats $component, ?array $header = null): string
    {
        return hash('xxh128', serialize([
            $component->heading, $component->createChatAction, $component->chatsSearch,
            $component->redirectToHomeAction, app()->getLocale(), $header ?? self::values($component),
        ]));
    }

    private static function values(Chats $component): array
    {
        $panel = $component->panel();

        $hasSettings = $panel->hasSettings();
        $hasMessageRequests = $panel->hasMessageRequests();
        $canCreateGroups = $panel->hasGroups() && $panel->hasCreateGroupAction() && Access::createGroups(auth()->user());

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
