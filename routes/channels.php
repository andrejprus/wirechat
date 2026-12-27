<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Log;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Helpers\MorphClassResolver;
use Wirechat\Wirechat\PanelRegistry;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\PanelContext;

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

$registry = app(PanelRegistry::class);
$panels = $registry->all();

if (empty($panels)) {
    Log::warning('No panels registered in wirechatPanelRegistry for channels');

    return;
}

// Laravel normally supplies the viewer. Policies may also read the current guard and panel.
$authorize = static function ($user, string $panelId, Closure $check): bool {
    $panel = app(PanelRegistry::class)->get($panelId);
    if ($panel === null) {
        return false;
    }

    $context = new PanelContext;
    try {
        $guard = $context->activate($panel);
        if ($user === null && $guard !== null) {
            $user = Auth::guard($guard)->user();
        }

        return $user !== null && Access::panel($user, $panel) && $check($user);
    } finally {
        $context->restore();
    }
};

foreach ($panels as $panel) {
    $panelId = $panel->getId();
    // Laravel resolves the viewer with these options before calling either policy.
    $previous = $registry->getCurrent();
    try {
        $registry->setCurrent($panelId);
        $options = ['guards' => $panel->getGuards(), 'middleware' => $panel->getMiddleware()];
    } finally {
        $registry->restoreCurrent($previous);
    }

    Broadcast::channel("{$panelId}.conversation.{conversationId}", static function ($user, $conversationId) use ($panelId, $authorize) {
        // The channel panel remains selected for the conversation broadcast response.
        app(PanelRegistry::class)->setCurrent($panelId);

        return $authorize($user, $panelId, static function ($viewer) use ($conversationId): bool {
            $conversation = Wirechat::conversationModelClass()::find($conversationId);

            return $conversation && Access::viewChat($viewer, $conversation);
        });
    }, $options);

    Broadcast::channel("{$panelId}.participant.{encodedType}.{id}", static function ($user, $encodedType, $id) use ($panelId, $authorize) {
        return $authorize($user, $panelId, static fn ($viewer): bool => $viewer->getKey() !== null
            && (string) $viewer->getKey() === (string) $id
            && MorphClassResolver::encode($viewer->getMorphClass()) === strtolower($encodedType));
    }, $options);
}
