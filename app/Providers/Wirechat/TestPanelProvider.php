<?php

namespace App\Providers\Wirechat;

use App\Models\User;
use Wirechat\Wirechat\Http\Resources\WirechatUserResource;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelProvider;
use Wirechat\Wirechat\Support\Like;

class TestPanelProvider extends PanelProvider
{
    #[\Override]
    public function panel(Panel $panel): Panel
    {
        // Actions a visitor of the local demo needs to try the chat.
        if (config('demo.enabled')) {
            $panel->createChatAction()
                ->createGroupAction()
                ->attachments()
                ->emojiPicker()
                ->clearChatAction()
                ->deleteChatAction()
                ->groupInvitations()
                ->copyMessageAction()
                ->downloadAttachmentAction()
                ->editMessageAction()
                ->messageReactions();
        }

        return $panel
            ->id('test')
            ->path('test')
            ->settings()
            // A first contact waits in the recipient's Requests drawer until accepted.
            ->messageRequests()
            ->chatsSearch(true)
            ->searchUsersUsing(function ($needle) {
                return WirechatUserResource::collection(
                    User::query()
                        ->where(function ($q) use ($needle) {
                            foreach (['name'] as $field) {
                                Like::orWhereContains($q, $field, (string) $needle);
                            }
                        })
                        ->get()
                );

            })
            ->middleware(['web', 'auth'])
            // The demo has no Echo server, which web push needs.
            ->webPushNotifications(! config('demo.enabled'))
            ->favicon(config('demo.enabled') ? '/brand/favicon.svg' : null)
            ->default();
    }
}
