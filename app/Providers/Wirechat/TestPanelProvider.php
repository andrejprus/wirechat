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
        return $panel
            ->id('test')
            ->path('chats')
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
            ->webPushNotifications()
            ->default();
    }
}
