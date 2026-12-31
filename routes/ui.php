<?php

use Illuminate\Support\Facades\Route;
use Wirechat\Wirechat\Http\Controllers\Ui\ChatController;
use Wirechat\Wirechat\Http\Controllers\Ui\ChatListController;
use Wirechat\Wirechat\Http\Controllers\Ui\ChatListSettingsController;
use Wirechat\Wirechat\Http\Controllers\Ui\ChatLookupController;
use Wirechat\Wirechat\Http\Controllers\Ui\ChatRowController;
use Wirechat\Wirechat\Http\Controllers\Ui\ChatWriteController;
use Wirechat\Wirechat\Http\Controllers\Ui\DownloadController;
use Wirechat\Wirechat\Http\Controllers\Ui\LockController;
use Wirechat\Wirechat\Http\Controllers\Ui\MessageController;
use Wirechat\Wirechat\Http\Controllers\Ui\SendController;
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
        ->group(static function () use ($panel, $id): void {
            $chat = ['throttle:wirechat-ui-read', ...$panel->getChatMiddleware()];
            // A page asks for this by itself: its own budget leaves the other reads theirs.
            $sync = ['throttle:wirechat-ui-sync', ...$panel->getChatMiddleware()];
            $write = ['throttle:wirechat-ui-write', ...$panel->getChatMiddleware()];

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

                Route::controller(ChatLookupController::class)->group(static function (): void {
                    Route::get('chats/{conversation}/reactions', 'reactions')->name('chats.reactions');
                    Route::get('chats/{conversation}/read-info', 'readInfo')->name('chats.read-info');
                    Route::get('chats/{conversation}/mention-candidates', 'mentionCandidates')->name('chats.mention-candidates');
                    Route::get('chats/{conversation}/photo-tag-candidates', 'photoTagCandidates')->name('chats.photo-tag-candidates');
                    Route::get('chats/{conversation}/next-unread', 'nextUnread')->name('chats.next-unread');
                });
            });

            // A plain link saves it, and a link cannot send the viewer's header: membership, the PIN
            // and what may be seen decide alone.
            Route::get('chats/{conversation}/download', [DownloadController::class, 'show'])
                ->middleware(['wirechat.ui.screen:'.Screen::Chat->value, ...$chat])
                ->withoutMiddleware("wirechat.ui.viewer:{$id}")
                ->name('chats.download');

            Route::get('chats/{conversation}/sync', [ChatController::class, 'sync'])
                ->middleware(['wirechat.ui.screen:'.Screen::Chat->value, ...$sync])
                ->name('chats.sync');

            // Writes into an open chat. Each runs the guards of its window again.
            Route::middleware(['wirechat.ui.screen:'.Screen::Chat->value, ...$write])->group(static function (): void {
                Route::post('chats/{conversation}/messages', [SendController::class, 'store'])->name('chats.send');
                Route::post('chats/{conversation}/heart', [SendController::class, 'heart'])->name('chats.heart');
                Route::post('chats/{conversation}/recordings', [SendController::class, 'recording'])->name('chats.recording');
                Route::post('chats/{conversation}/sends/delivered', [SendController::class, 'delivered'])->name('chats.delivered');

                Route::controller(MessageController::class)->group(static function (): void {
                    Route::post('chats/{conversation}/messages/react', 'react')->name('chats.react');
                    Route::post('chats/{conversation}/quick-reaction', 'quickReaction')->name('chats.quick-reaction');
                    Route::post('chats/{conversation}/messages/pin', 'pin')->name('chats.pin');
                    Route::post('chats/{conversation}/messages/unpin', 'unpin')->name('chats.unpin');
                    Route::post('chats/{conversation}/messages/unpin-all', 'unpinAll')->name('chats.unpin-all');
                    Route::post('chats/{conversation}/messages/important', 'important')->name('chats.important');
                    Route::post('chats/{conversation}/messages/needs-reply', 'needsReply')->name('chats.needs-reply');
                    Route::post('chats/{conversation}/messages/delete', 'delete')->name('chats.delete-message');
                    Route::post('chats/{conversation}/messages/delete-many', 'deleteMany')->name('chats.delete-messages');
                    Route::post('chats/{conversation}/messages/editable', 'editable')->name('chats.editable');
                    Route::post('chats/{conversation}/messages/edit', 'edit')->name('chats.edit');
                    Route::post('chats/{conversation}/messages/open-author', 'openAuthor')->name('chats.open-author');
                    Route::post('chats/{conversation}/messages/open-tagged', 'openTagged')->name('chats.open-tagged');
                    Route::post('chats/{conversation}/open-invite', 'openInvite')->name('chats.open-invite');
                });
            });

            // Writes about the open chat itself.
            Route::middleware(['wirechat.ui.screen:'.Screen::Chat->value, ...$write])->controller(ChatWriteController::class)->group(static function (): void {
                Route::post('chats/{conversation}/opened', 'opened')->name('chats.opened');
                Route::post('chats/{conversation}/draft', 'draft')->name('chats.draft');
                Route::post('chats/{conversation}/mute', 'mute')->name('chats.mute');
                Route::post('chats/{conversation}/unmute', 'unmute')->name('chats.unmute');
                Route::post('chats/{conversation}/clear', 'clear')->name('chats.clear');
                Route::post('chats/{conversation}/delete', 'delete')->name('chats.delete');
                Route::post('chats/{conversation}/leave', 'leave')->name('chats.leave');
                Route::post('chats/{conversation}/lock', 'lock')->name('chats.lock');
                Route::post('chats/{conversation}/request/accept', 'acceptRequest')->name('chats.request-accept');
                Route::post('chats/{conversation}/request/dismiss', 'dismissRequest')->name('chats.request-dismiss');
            });

            // Sent by the page itself, so it counts against the budget of what the page does by itself.
            Route::post('chats/{conversation}/read', [ChatWriteController::class, 'read'])
                ->middleware(['wirechat.ui.screen:'.Screen::Chat->value, ...$sync])
                ->name('chats.read');

            // What the menu of a listed chat does.
            Route::middleware(['wirechat.ui.screen:'.Screen::ChatList->value.','.Screen::Chat->value, ...$write])->controller(ChatRowController::class)->group(static function (): void {
                Route::post('chats/{conversation}/row/read', 'read')->name('chats.row.read');
                Route::post('chats/{conversation}/row/unread', 'unread')->name('chats.row.unread');
                Route::post('chats/{conversation}/row/noreply', 'dismissReply')->name('chats.row.noreply');
                Route::post('chats/{conversation}/row/mute', 'mute')->name('chats.row.mute');
                Route::post('chats/{conversation}/row/unmute', 'unmute')->name('chats.row.unmute');
                Route::post('chats/{conversation}/row/archive', 'archive')->name('chats.row.archive');
                Route::post('chats/{conversation}/row/unarchive', 'unarchive')->name('chats.row.unarchive');
                Route::post('chats/{conversation}/row/lists', 'lists')->name('chats.row.lists');
                Route::post('chats/{conversation}/row/clear', 'clear')->name('chats.row.clear');
                Route::post('chats/{conversation}/row/delete', 'delete')->name('chats.row.delete');
                Route::post('chats/{conversation}/row/leave', 'leave')->name('chats.row.leave');
                Route::post('chats/{conversation}/row/lock', 'lock')->name('chats.row.lock');
            });

            // A chat behind a PIN: these are what opens it, so only the last one needs it open.
            Route::middleware(['wirechat.ui.screen:'.Screen::Chat->value, ...$write])->controller(LockController::class)->group(static function (): void {
                Route::post('chats/{conversation}/unlock', 'unlock')->name('chats.unlock');
                Route::post('chats/{conversation}/unlock-password', 'unlockWithPassword')->name('chats.unlock-password');
                Route::post('chats/{conversation}/keep', 'keep')->name('chats.keep');
            });

            // The list asks by itself when it is first drawn; what it is given is gone from the session.
            Route::post('handoffs', [ChatListController::class, 'handoffs'])
                ->middleware(['wirechat.ui.screen:'.Screen::ChatList->value, 'throttle:wirechat-ui-write'])
                ->name('handoffs');

            Route::post('list-state', [ChatListController::class, 'keep'])
                ->middleware(['wirechat.ui.screen:'.Screen::ChatList->value, 'throttle:wirechat-ui-write'])
                ->name('chats.list-state');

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
