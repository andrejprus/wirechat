<?php

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Wirechat\Wirechat\Http\Controllers\AlertsController;
use Wirechat\Wirechat\Http\Controllers\AttachmentController;
use Wirechat\Wirechat\Http\Controllers\AttachmentImageController;
use Wirechat\Wirechat\Http\Controllers\ChangesController;
use Wirechat\Wirechat\Http\Controllers\DeviceFeedController;
use Wirechat\Wirechat\Http\Controllers\GroupPhotoController;
use Wirechat\Wirechat\Http\Controllers\GroupRulesController;
use Wirechat\Wirechat\Http\Controllers\InviteController;
use Wirechat\Wirechat\Http\Controllers\MediaController;
use Wirechat\Wirechat\Http\Controllers\PresenceController;
use Wirechat\Wirechat\Http\Controllers\SearchController;
use Wirechat\Wirechat\Middleware\PersistPanelMiddleware;
use Wirechat\Wirechat\Middleware\RedirectSecretChat;
use Wirechat\Wirechat\PanelRegistry;
use Wirechat\Wirechat\Support\Thumbnails;

Route::name('wirechat.')
    ->group(function () {
        // Used when wirechat.storage.protect_attachments is on. It checks the
        // panel's guards and the user's membership itself.
        Route::get('/wirechat/attachments/{attachment}', [AttachmentController::class, 'show'])
            ->middleware(['web', 'wirechat.setPanel'])
            ->whereNumber('attachment')
            ->name('attachment');

        // Used when wirechat.storage.protect_group_photos is on; the signed address is checked.
        Route::get('/wirechat/group-photos/{attachment}', [GroupPhotoController::class, 'photo'])
            ->middleware('web')
            ->whereNumber('attachment')
            ->name('group-photo');

        // A new signed address for an expired one, behind the same checks.
        Route::get('/wirechat/attachments/{attachment}/link', [AttachmentController::class, 'link'])
            ->middleware(['web', 'wirechat.setPanel', 'throttle:120,1,wirechat-attachment-link'])
            ->whereNumber('attachment')
            ->name('attachment.link');

        // Resized copies for panels with imageThumbnails(), behind the same check.
        Route::get('/wirechat/attachments/{attachment}/{size}', [AttachmentImageController::class, 'image'])
            ->middleware(['web', 'wirechat.setPanel'])
            ->whereNumber('attachment')
            ->whereIn('size', array_keys(Thumbnails::SIZES))
            ->name('attachment.image');

        $panels = app(PanelRegistry::class)->all();
        if (empty($panels)) {
            Log::warning('No panels registered in wirechatPanelRegistry');

            return;
        }

        foreach ($panels as $panel) {
            // Addresses name the panel by its path; route names keep the id.
            $segment = $panel->getRoutePrefix() ?: $panel->getId();

            if ($panel->shouldRegisterInviteRoutes()) {
                Route::prefix($panel->getRoutePrefix())
                    ->name("{$panel->getPath()}.")
                    ->middleware([
                        'web',
                        "wirechat.setPanel:{$panel->getId()}",
                    ])
                    ->group(function () use ($panel) {
                        Route::get('/invites/{token}', [InviteController::class, 'show'])
                            ->middleware('throttle:wirechat-invite')
                            ->where('token', '[A-Za-z0-9]{16,64}')
                            ->name('invite.show');
                        Route::post('/invites/{token}/join', [InviteController::class, 'join'])
                            ->middleware('throttle:wirechat-invite')
                            ->where('token', '[A-Za-z0-9]{16,64}')
                            ->name('invite.join');

                        if ($panel->hasGroupRules()) {
                            Route::get('/invites/{token}/rules', [GroupRulesController::class, 'invite'])
                                ->middleware('throttle:wirechat-invite')
                                ->where('token', '[A-Za-z0-9]{16,64}')
                                ->name('invite.rules');
                        }
                    });
            }

            // The full-window photo and video viewer of the panel's chats.
            Route::get('wirechat/media/'.$segment.'/{conversation}', [MediaController::class, 'index'])
                ->middleware(array_merge(
                    ['web', "wirechat.setPanel:{$panel->getId()}"],
                    $panel->getMiddleware(),
                    ["wirechat.panelAccess:{$panel->getId()}"],
                ))
                ->name("media.{$panel->getId()}");

            // Message search, its calendar and the shared media lists.
            Route::prefix('wirechat/search/'.$segment)
                ->middleware(array_merge(
                    ['web', "wirechat.setPanel:{$panel->getId()}"],
                    $panel->getMiddleware(),
                    ["wirechat.panelAccess:{$panel->getId()}", 'throttle:120,1,wirechat-search'],
                ))
                ->group(function () use ($panel) {
                    Route::get('/', [SearchController::class, 'all'])->name("search.{$panel->getId()}");
                    Route::get('/{conversation}', [SearchController::class, 'chat'])->name("search.{$panel->getId()}.chat");
                });

            // What a phone that keeps the panel connected shows as notifications.
            Route::get('wirechat/device/'.$segment, DeviceFeedController::class)
                ->middleware(array_merge(
                    ['web', "wirechat.setPanel:{$panel->getId()}"],
                    $panel->getMiddleware(),
                    ["wirechat.panelAccess:{$panel->getId()}", 'throttle:120,1,wirechat-device'],
                ))
                ->name("device.{$panel->getId()}");

            // What an open page asks while no live connection tells it, and now and then while one does.
            Route::get('wirechat/changes/'.$segment.'/{conversation?}', ChangesController::class)
                ->middleware(array_merge(
                    ['web', "wirechat.setPanel:{$panel->getId()}"],
                    $panel->getMiddleware(),
                    ["wirechat.panelAccess:{$panel->getId()}", 'throttle:240,1,wirechat-changes'],
                ))
                ->name("changes.{$panel->getId()}");

            // What an open page that nobody looks at asks, to sound for a new message.
            Route::get('wirechat/alerts/'.$segment, AlertsController::class)
                ->middleware(array_merge(
                    ['web', "wirechat.setPanel:{$panel->getId()}"],
                    $panel->getMiddleware(),
                    ["wirechat.panelAccess:{$panel->getId()}", 'throttle:120,1,wirechat-alerts'],
                ))
                ->name("alerts.{$panel->getId()}");

            // Heartbeat and typing of the panel's pages and widgets.
            if ($panel->hasPresence()) {
                Route::prefix('wirechat/presence/'.$segment)
                    ->name("presence.{$panel->getId()}.")
                    ->middleware(array_merge(
                        ['web', "wirechat.setPanel:{$panel->getId()}"],
                        $panel->getMiddleware(),
                        ["wirechat.panelAccess:{$panel->getId()}"],
                    ))
                    ->group(function () {
                        Route::post('/beat', [PresenceController::class, 'beat'])
                            ->middleware('throttle:120,1,wirechat-beat')
                            ->name('beat');
                        Route::post('/typing', [PresenceController::class, 'typing'])
                            ->middleware('throttle:90,1,wirechat-typing')
                            ->name('typing');
                    });
            }

            if (! $panel->hasRoutes()) {
                continue;
            }

            Route::prefix($panel->getRoutePrefix())
                ->name("{$panel->getPath()}.")
                ->middleware(array_merge(
                    ['web', "wirechat.setPanel:{$panel->getId()}"],
                    $panel->getMiddleware(),
                    [
                        "wirechat.panelAccess:{$panel->getId()}",
                        // Repeats the panel's own middleware on Livewire updates.
                        PersistPanelMiddleware::class.":{$panel->getId()}",
                    ]
                ))
                ->group(function () use ($panel) {
                    Route::view('/', 'wirechat::pages.chats', ['panel' => $panel->getId()])
                        ->name('chats');

                    if ($panel->hasGroupRules()) {
                        Route::get('/{conversation}/rules', [GroupRulesController::class, 'show'])
                            ->name('rules');
                    }

                    Route::view('/{conversation}', 'wirechat::pages.chat', ['panel' => $panel->getId()])
                        ->middleware([...$panel->getChatMiddleware(), RedirectSecretChat::class.":{$panel->getId()}"])
                        ->name('chat');
                });
        }
    });
