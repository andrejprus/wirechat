<?php

namespace Workbench\App\Providers\Wirechat;

use Wirechat\Wirechat\Http\Resources\WirechatUserResource;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelProvider;
use Workbench\App\Models\User;

class TestPanelProvider extends PanelProvider
{
    #[\Override]
    public function panel(Panel $panel): Panel
    {
        // Actions a visitor of the local demo needs to try the chat.
        if (env('WIRECHAT_DEMO')) {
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
                                $q->orWhere($field, 'like', "%{$needle}%");
                            }
                        })
                        ->get()
                );

            })
            ->middleware(['web', 'auth'])
            // The demo has no Echo server, which web push needs.
            ->webPushNotifications(! env('WIRECHAT_DEMO'))
            ->favicon(env('WIRECHAT_DEMO') ? '/brand/favicon.svg' : null)
            ->default();
    }
}
