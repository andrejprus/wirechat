<?php

use Illuminate\Support\Facades\Route;
use Wirechat\Wirechat\Http\Controllers\SecretChatController;
use Wirechat\Wirechat\PanelRegistry;

foreach (app(PanelRegistry::class)->all() as $panel) {
    if (! $panel->hasSecretChats()) {
        continue;
    }

    Route::prefix(trim($panel->getRoutePrefix().'/secret', '/'))
        ->name("wirechat.secret.{$panel->getId()}.")
        ->middleware(array_merge(
            ['web', "wirechat.setPanel:{$panel->getId()}"],
            $panel->getMiddleware(),
            ["wirechat.panelAccess:{$panel->getId()}"],
        ))
        ->group(function () {
            Route::middleware('throttle:240,1,wirechat-secret')->group(function () {
                Route::get('/identity', [SecretChatController::class, 'identity'])->name('identity');
                Route::get('/history', [SecretChatController::class, 'history'])->name('history');
                Route::get('/{conversation}/state', [SecretChatController::class, 'state'])->name('state');
                Route::get('/{conversation}', [SecretChatController::class, 'show'])->name('show');
            });
            Route::middleware('throttle:60,1,wirechat-secret-write')->group(function () {
                Route::put('/identity', [SecretChatController::class, 'storeIdentity'])->name('identity.store');
                Route::post('/devices', [SecretChatController::class, 'storeDevice'])->name('devices');
                Route::post('/{conversation}/start', [SecretChatController::class, 'start'])->name('start');
                Route::post('/{conversation}/keys', [SecretChatController::class, 'storeKeys'])->name('keys');
                Route::post('/{conversation}/messages', [SecretChatController::class, 'store'])->name('send');
                Route::patch('/{conversation}/messages/{message}', [SecretChatController::class, 'update'])->name('edit');
                Route::delete('/{conversation}/messages/{message}', [SecretChatController::class, 'destroy'])->name('delete');
            });
        });
}
