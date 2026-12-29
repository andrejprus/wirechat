<?php

use Illuminate\Support\Facades\Route;
use Wirechat\Wirechat\PanelRegistry;

/*
 * The endpoints of the Vue screens of each panel, under wirechat/ui/{panel path}. Each group
 * inside names its screens with "wirechat.ui.screen:..." and then sets its own throttle, and a
 * route with {conversation} adds the panel's chat middleware. The viewer is compared before the
 * panel's middleware, so that a stale tab hears of another account before anything about it.
 */
foreach (app(PanelRegistry::class)->all() as $panel) {
    $id = $panel->getId();

    Route::prefix('wirechat/ui/'.($panel->getRoutePrefix() ?: $id))
        ->name("wirechat.ui.{$id}.")
        ->middleware(array_merge(
            ['web', "wirechat.setPanel:{$id}", 'auth', "wirechat.ui.viewer:{$id}"],
            $panel->getMiddleware(),
            ["wirechat.ui.panelAccess:{$id}"],
        ))
        ->group(static function (): void {});
}
