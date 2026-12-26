<?php

namespace Wirechat\Wirechat\Tests\Performance\Upgrade;

use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelProvider;

final class FixturePanel extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel->id('test')->path('test')->default()->middleware(['web', 'auth'])
            ->groups()->createChatAction()->createGroupAction()->attachments()->messageRequests()->groupInvitations();
    }
}
