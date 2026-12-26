<?php

use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelProvider;

/** Panel of the stand-alone audit scripts. Methods a release does not have are skipped. */
class AuditPanelProvider extends PanelProvider
{
    public const EMOJIS = ['👍', '❤️', '😂', '😮', '😢', '🙏', '🔥', '🎉', '👏'];

    public function panel(Panel $panel): Panel
    {
        $panel->id('test')->path('test')->default()->middleware(['web', 'auth']);

        foreach (['createChatAction', 'createGroupAction', 'groups', 'attachments', 'messageReactions', 'messageRequests', 'groupInvitations', 'settings', 'chatsSearch', 'deleteChatAction', 'clearChatAction'] as $method) {
            if ($method === 'messageReactions' && getenv('AUDIT_NO_REACTIONS')) {
                continue;
            }
            if (method_exists($panel, $method)) {
                $panel->{$method}();
            }
        }

        if (method_exists($panel, 'reactionEmojis')) {
            $panel->reactionEmojis(self::EMOJIS);
        }

        return $panel;
    }
}
