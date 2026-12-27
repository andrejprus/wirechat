<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Facades\Wirechat;

/**
 * pages.invite and pages.invite-inactive.
 */
class InvitePage extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $panel = Wirechat::currentPanel();
        $invite = $data['invite'] ?? null;

        return ['pageLayout' => $panel->getInvitePageLayout()]
            + ($invite ? ['joinUrl' => $panel->inviteJoinRoute($invite->token)] : []);
    }
}
