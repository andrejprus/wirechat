<?php

namespace Workbench\App\Providers\Wirechat;

use Wirechat\Wirechat\Http\Resources\WirechatUserResource;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelProvider;
use Workbench\App\Models\User;

class TestPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        // Actions a visitor of the local demo needs to try the chat.
        if (env('WIRECHAT_DEMO')) {
            $panel->createChatAction()
                ->createGroupAction()
                ->attachments()
                ->emojiPicker()
                ->groupInvitations();
        }

        return $panel
            ->id('test')
            ->path('test')
            ->settings()
            // Off in the demo, so a new chat shows in both users' lists at once.
            ->messageRequests(! env('WIRECHAT_DEMO'))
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
            ->favicon(env('WIRECHAT_DEMO') ? 'data:,' : null)
            ->default();
    }
}
