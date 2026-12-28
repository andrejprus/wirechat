<?php

/*
 * The application's administration pages (see AdminServiceProvider).
 */

use App\Http\Middleware\EnsureAdministrator;
use Illuminate\Support\Facades\Route;
use Wirechat\Wirechat\Facades\Wirechat;

// The pages wear the colours and layout of the chat panel.
$panel = Wirechat::getDefaultPanel()->getId();

Route::middleware(['web', "wirechat.setPanel:{$panel}", 'auth', 'verified', EnsureAdministrator::class])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () use ($panel): void {
        foreach (['statistics' => '/', 'users' => '/users', 'groups' => '/groups', 'journal' => '/journal', 'sign-ins' => '/sign-ins'] as $page => $uri) {
            Route::view($uri, 'app::admin.page', ['panel' => $panel, 'page' => $page])->name($page);
        }
    });
