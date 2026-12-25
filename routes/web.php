<?php

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Wirechat\Wirechat\Http\Controllers\AttachmentController;
use Wirechat\Wirechat\Http\Controllers\AttachmentImageController;
use Wirechat\Wirechat\Http\Controllers\InviteController;
use Wirechat\Wirechat\Middleware\PersistPanelMiddleware;
use Wirechat\Wirechat\PanelRegistry;
use Wirechat\Wirechat\Support\Thumbnails;

Route::name('wirechat.')
    ->group(function () {
        // Used when wirechat.storage.protect_attachments is on. It checks the
        // panel's guards and the user's membership itself.
        Route::get('/wirechat/attachments/{attachment}', [AttachmentController::class, 'show'])
            ->middleware('web')
            ->whereNumber('attachment')
            ->name('attachment');

        // Resized copies for panels with imageThumbnails(), behind the same check.
        Route::get('/wirechat/attachments/{attachment}/{size}', [AttachmentImageController::class, 'image'])
            ->middleware('web')
            ->whereNumber('attachment')
            ->whereIn('size', array_keys(Thumbnails::SIZES))
            ->name('attachment.image');

        $panels = app(PanelRegistry::class)->all();
        if (empty($panels)) {
            Log::warning('No panels registered in wirechatPanelRegistry');

            return;
        }

        foreach ($panels as $panel) {
            if ($panel->shouldRegisterInviteRoutes()) {
                Route::prefix($panel->getRoutePrefix())
                    ->name("{$panel->getPath()}.")
                    ->middleware([
                        'web',
                        "wirechat.setPanel:{$panel->getId()}",
                    ])
                    ->group(function () {
                        Route::get('/invites/{token}', [InviteController::class, 'show'])
                            ->middleware('throttle:wirechat-invite')
                            ->where('token', '[A-Za-z0-9]{16,64}')
                            ->name('invite.show');
                        Route::post('/invites/{token}/join', [InviteController::class, 'join'])
                            ->middleware('throttle:wirechat-invite')
                            ->where('token', '[A-Za-z0-9]{16,64}')
                            ->name('invite.join');
                    });
            }

            if (! $panel->hasRoutes()) {
                continue;
            }

            Route::prefix($panel->getRoutePrefix())
                ->name("{$panel->getPath()}.")
                ->middleware(array_merge(
                    ['web'],
                    $panel->getMiddleware(),
                    [
                        "wirechat.setPanel:{$panel->getId()}",
                        "wirechat.panelAccess:{$panel->getId()}",
                        // Repeats the panel's own middleware on Livewire updates.
                        PersistPanelMiddleware::class.":{$panel->getId()}",
                    ]
                ))
                ->group(function () use ($panel) {
                    Route::view('/', 'wirechat::pages.chats', ['panel' => $panel->getId()])
                        ->name('chats');

                    Route::view('/{conversation}', 'wirechat::pages.chat', ['panel' => $panel->getId()])
                        ->middleware($panel->getChatMiddleware())
                        ->name('chat');
                });
        }
    });
