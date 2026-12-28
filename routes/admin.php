<?php

/*
 * The application's administration pages (see AdminServiceProvider).
 */

use App\Http\Controllers\Admin\PhotoController;
use App\Http\Controllers\ManifestController;
use App\Http\Middleware\EnsureAdministrator;
use App\Moderation\AppealFileDownload;
use App\Moderation\EvidenceDownload;
use App\Moderation\ReportFileDownload;
use Illuminate\Support\Facades\Route;
use Wirechat\Wirechat\Facades\Wirechat;

// Public: what accounts can be restricted for.
Route::middleware('web')->group(fn () => Route::view('/rules', 'app::rules')->name('rules'));
Route::middleware('web')->get('/site.webmanifest', ManifestController::class)->name('manifest');

// The pages wear the colours and layout of the chat panel.
$panel = Wirechat::getDefaultPanel()->getId();

Route::middleware(['web', "wirechat.setPanel:{$panel}", 'auth', 'verified', EnsureAdministrator::class])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () use ($panel): void {
        Route::get('/photos/{kind}/{id}', PhotoController::class)->whereIn('kind', ['user', 'group'])->whereNumber('id')->name('photo');
        Route::get('/appeal-files/{appeal}', AppealFileDownload::class)->whereNumber('appeal')->name('appeal-file');
        Route::get('/report-files/{report}', ReportFileDownload::class)->whereNumber('report')->name('report-file');
        Route::get('/evidence/{case}', EvidenceDownload::class)->whereNumber('case')->name('evidence');

        foreach (['statistics' => '/', 'users' => '/users', 'groups' => '/groups', 'reports' => '/reports', 'journal' => '/journal', 'sign-ins' => '/sign-ins', 'appeals' => '/appeals', 'bin' => '/bin', 'settings' => '/settings', 'roles' => '/roles', 'search' => '/search', 'reasons' => '/reasons', 'system' => '/system', 'announcements' => '/announcements', 'approvals' => '/approvals', 'requests' => '/requests', 'templates' => '/templates', 'jobs' => '/jobs', 'cases' => '/cases', 'conversations' => '/conversations', 'files' => '/files'] as $page => $uri) {
            Route::view($uri, 'app::admin.page', ['panel' => $panel, 'page' => $page])->name($page);
        }

        // Any other single record; the component checks the right its kind needs.
        Route::view('/record/{kind}/{record}', 'app::admin.page', ['panel' => $panel, 'page' => 'record'])
            ->where(['kind' => '[a-z]+', 'record' => '[a-z0-9_.-]+'])->name('record');
    });
