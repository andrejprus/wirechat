<?php

/*
 * The application's administration pages (see AdminServiceProvider).
 */

use App\Http\Middleware\EnsureAdministrator;
use App\Moderation\EvidenceDownload;
use Illuminate\Support\Facades\Route;
use Wirechat\Wirechat\Facades\Wirechat;

// Public: what accounts can be restricted for.
Route::middleware('web')->group(fn () => Route::view('/rules', 'app::rules')->name('rules'));

// The pages wear the colours and layout of the chat panel.
$panel = Wirechat::getDefaultPanel()->getId();

Route::middleware(['web', "wirechat.setPanel:{$panel}", 'auth', 'verified', EnsureAdministrator::class])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () use ($panel): void {
        Route::get('/evidence/{case}', EvidenceDownload::class)->whereNumber('case')->name('evidence');

        foreach (['statistics' => '/', 'users' => '/users', 'groups' => '/groups', 'journal' => '/journal', 'sign-ins' => '/sign-ins', 'appeals' => '/appeals', 'bin' => '/bin'] as $page => $uri) {
            Route::view($uri, 'app::admin.page', ['panel' => $panel, 'page' => $page])->name($page);
        }
    });
