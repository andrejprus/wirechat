<?php

use App\Http\Controllers\Account\AccountMenuController;
use App\Http\Controllers\Account\OccasionCardsController;
use App\Services\Account\AccountScreen;
use Illuminate\Support\Facades\Route;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Ui\Screen;

/*
 * The endpoints of the application's own Vue screens for the signed-in account, under
 * account/ui, behind the same chain as those of the panel (routes/ui.php of the package).
 * Each names the chat list and the open chat beside its own screen: they ask for these
 * components whatever the application's stage is.
 */
$panel = Wirechat::getDefaultPanel();
$id = $panel->getId();

Route::prefix('account/ui')
    ->name('account.ui.')
    ->middleware(array_merge(
        ['web', "wirechat.setPanel:{$id}", 'auth', "wirechat.ui.viewer:{$id}"],
        $panel->getMiddleware(),
        ["wirechat.ui.panelAccess:{$id}"],
    ))
    ->group(static function (): void {
        $screens = static fn (AccountScreen $own): string => 'wirechat.ui.screen:'
            .implode(',', [$own->value, Screen::ChatList->value, Screen::Chat->value]);

        Route::get('account-menu', [AccountMenuController::class, 'show'])
            ->middleware([$screens(AccountScreen::AccountMenu), 'throttle:wirechat-ui-read'])
            ->name('account-menu');

        Route::middleware($screens(AccountScreen::OccasionCards))->controller(OccasionCardsController::class)->group(static function (): void {
            Route::get('occasion-cards', 'index')->middleware('throttle:wirechat-ui-read')->name('occasion-cards');

            Route::middleware('throttle:wirechat-ui-write')->group(static function (): void {
                Route::post('occasion-cards/dismiss', 'dismiss')->name('occasion-cards.dismiss');
                Route::post('occasion-cards/claim', 'claim')->name('occasion-cards.claim');
            });
        });
    });
