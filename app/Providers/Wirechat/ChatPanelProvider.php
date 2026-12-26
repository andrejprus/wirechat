<?php

namespace App\Providers\Wirechat;

use App\Providers\AppServiceProvider;
use Wirechat\Wirechat\Panel;

/**
 * The application's chat panel. The tests use TestPanelProvider, its base.
 * Its id and path stay "test": links, invites and channel names carry them.
 */
class ChatPanelProvider extends TestPanelProvider
{
    #[\Override]
    public function panel(Panel $panel): Panel
    {
        return parent::panel($panel)
            // Unverified users are sent to the verification page.
            ->middleware(['verified'])
            ->createChatAction()
            ->createGroupAction()
            ->attachments()
            ->emojiPicker()
            ->clearChatAction()
            ->deleteChatAction()
            ->groupInvitations()
            ->copyMessageAction()
            ->downloadAttachmentAction()
            ->editMessageAction()
            ->messageReactions()
            ->broadcasting(fn () => AppServiceProvider::hasBroadcaster())
            // Web push also needs the service worker of `php artisan wirechat:setup-notifications`.
            ->webPushNotifications(fn () => AppServiceProvider::hasBroadcaster() && is_file(public_path('sw.js')))
            ->favicon('/brand/favicon.svg');
    }
}
