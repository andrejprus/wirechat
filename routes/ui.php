<?php

use Illuminate\Support\Facades\Route;
use Wirechat\Wirechat\Http\Controllers\Ui\ChatController;
use Wirechat\Wirechat\Http\Controllers\Ui\ChatListController;
use Wirechat\Wirechat\Http\Controllers\Ui\ChatListSettingsController;
use Wirechat\Wirechat\Http\Controllers\Ui\UploadController;
use Wirechat\Wirechat\Middleware\RefuseUploadsWithoutRoom;
use Wirechat\Wirechat\PanelRegistry;
use Wirechat\Wirechat\Ui\Screen;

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
        ->group(static function () use ($panel): void {
            $chat = ['throttle:wirechat-ui-read', ...$panel->getChatMiddleware()];
            // A page asks for this by itself: its own budget leaves the other reads theirs.
            $sync = ['throttle:wirechat-ui-sync', ...$panel->getChatMiddleware()];

            Route::get('chats', [ChatListController::class, 'index'])
                ->middleware(['wirechat.ui.screen:'.Screen::ChatList->value, 'throttle:wirechat-ui-read'])
                ->name('chats');

            Route::get('chats/{conversation}/menu', [ChatListController::class, 'menu'])
                ->middleware(['wirechat.ui.screen:'.Screen::ChatList->value.','.Screen::Chat->value, ...$chat])
                ->name('chats.menu');

            Route::middleware(['wirechat.ui.screen:'.Screen::Chat->value, ...$chat])->group(static function (): void {
                Route::get('chats/{conversation}', [ChatController::class, 'window'])->name('chats.window');
                Route::get('chats/{conversation}/header', [ChatController::class, 'header'])->name('chats.header');
                Route::get('chats/{conversation}/check', [ChatController::class, 'check'])->name('chats.check');
            });

            Route::get('chats/{conversation}/sync', [ChatController::class, 'sync'])
                ->middleware(['wirechat.ui.screen:'.Screen::Chat->value, ...$sync])
                ->name('chats.sync');

            // The budget and the disk room check of Livewire's own upload route.
            Route::post('chats/{conversation}/uploads', [UploadController::class, 'store'])
                ->middleware(['wirechat.ui.screen:'.Screen::Chat->value, 'throttle:30,1,livewire-upload', ...$panel->getChatMiddleware(), RefuseUploadsWithoutRoom::class])
                ->name('chats.uploads');

            Route::middleware('wirechat.ui.screen:'.Screen::ChatListSettings->value)->group(static function (): void {
                Route::get('settings/chat-list', [ChatListSettingsController::class, 'show'])
                    ->middleware('throttle:wirechat-ui-read')
                    ->name('settings.chat-list');
                Route::middleware('throttle:wirechat-ui-write')->group(static function (): void {
                    Route::post('settings/chat-list/waiting-reply', [ChatListSettingsController::class, 'waitingReply'])
                        ->name('settings.chat-list.waiting-reply');
                    Route::post('settings/chat-list/auto-archive', [ChatListSettingsController::class, 'autoArchive'])
                        ->name('settings.chat-list.auto-archive');
                });
            });
        });
}
