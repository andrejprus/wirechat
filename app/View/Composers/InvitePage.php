<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Group;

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

        $group = $invite?->inviteable;
        $showsRules = $group instanceof Group && filled($group->rules) && ! $group->hasPassword();

        return ['pageLayout' => $panel->getInvitePageLayout()]
            + ($invite ? [
                'joinUrl' => $panel->inviteJoinRoute($invite->token),
                'rulesUrl' => $showsRules ? $panel->inviteRulesRouteIfRegistered($invite->token) : null,
            ] : []);
    }
}
