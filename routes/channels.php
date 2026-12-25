<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Log;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Helpers\MorphClassResolver;
use Wirechat\Wirechat\PanelRegistry;
use Wirechat\Wirechat\Support\Access;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

$panels = app(PanelRegistry::class)->all();

if (empty($panels)) {
    Log::warning('No panels registered in wirechatPanelRegistry for channels');

    return;
}

// The user model decides who may use a panel, as for its pages.
$allows = static function ($user, string $panelId): bool {
    $panel = app(PanelRegistry::class)->get($panelId);

    return $panel !== null && Access::panel($user, $panel);
};

foreach ($panels as $panel) {
    $panelId = $panel->getId();
    $guards = $panel->getGuards();
    $middleware = $panel->getMiddleware();

    // Conversation channel
    Broadcast::channel("{$panelId}.conversation.{conversationId}", function ($user, $conversationId) use ($guards, $panelId, $allows) {
        app(PanelRegistry::class)->setCurrent($panelId);

        // If $user is already authenticated by the application's broadcast auth, use it
        if (! $user) {
            // Fallback to checking each guard defined in the panel
            $authenticatedUser = null;
            foreach ($guards as $guard) {
                if (Auth::guard($guard)->check()) {
                    $authenticatedUser = Auth::guard($guard)->user();
                    break;
                }
            }
            $user = $authenticatedUser ?? null;

            if (! $user) {
                return false;
            }
        }

        if (! $allows($user, $panelId)) {
            return false;
        }

        $conversation = Wirechat::conversationModelClass()::find($conversationId);

        return $conversation && Access::viewChat($user, $conversation);
    }, [
        'guards' => $guards,
        'middleware' => $middleware,
    ]);

    // Participant channel
    Broadcast::channel("{$panelId}.participant.{encodedType}.{id}", function ($user, $encodedType, $id) use ($guards, $panelId, $allows) {
        // If $user is already authenticated by the application's broadcast auth, use it
        if (! $user) {
            // Fallback to checking each guard defined in the panel
            $authenticatedUser = null;
            foreach ($guards as $guard) {
                if (Auth::guard($guard)->check()) {
                    $authenticatedUser = Auth::guard($guard)->user();
                    break;
                }
            }
            $user = $authenticatedUser ?? null;

            if (! $user) {
                return false;
            }
        }

        if (! $allows($user, $panelId)) {
            return false;
        }

        $morphType = MorphClassResolver::decode($encodedType);

        return $user->id == $id && $user->getMorphClass() == $morphType;
    }, [
        'guards' => $guards,
        'middleware' => $middleware,
    ]);
}
