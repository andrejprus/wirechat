<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;

/**
 * livewire.chat.partials.group-invite.
 */
class GroupInvitePreview extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        return [
            'hasVisibleSenderName' => $data['hasVisibleSenderName'] ?? false,
            'usesSolidOutgoingTone' => ($data['belongsToAuth'] ?? false) && ($data['hasSolidColorTone'] ?? false),
        ];
    }
}
