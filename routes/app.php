<?php

use App\Android\IdentityController;
use App\Android\ReleaseController;
use App\Http\Controllers\PublicFileController;
use App\Security\CspReport;
use Illuminate\Support\Facades\Route;
use Wirechat\Wirechat\Facades\Wirechat;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| The application's own routes. The chat routes of the panels come from the
| package (routes/web.php), the sign-in pages from routes/auth.php.
|
*/

// Asked per request: the panel's routes are not named yet while this file loads.
Route::get('/', fn () => redirect(Wirechat::getDefaultPanel()->chatsRoute(false)));

// The updates of the Android app, without the web middleware: no session, sign-in or maintenance stands in the way.
Route::withoutMiddleware('web')->controller(ReleaseController::class)->group(function (): void {
    Route::get('/android/release', 'show')->name('android.release');
    Route::get('/android/Wirechat.apk', 'download')->name('android.download');
});

// Proof for the app that this is its server. It comes before any sign-in, so it has no session either.
Route::withoutMiddleware('web')->middleware('throttle:120,1,android-identity')
    ->controller(IdentityController::class)->group(function (): void {
        Route::get('/android/identity', 'sign')->name('android.identity');
        Route::get('/android/identity/key', 'key')->name('android.identity.key');
    });

// The public disk, asked here only where the web folder has no link to it. No session: the logo
// is on the sign-in page.
Route::get('/storage/{path}', PublicFileController::class)->where('path', '.*')
    ->withoutMiddleware('web')->name('public.file');

// What the Content-Security-Policy refused. A browser sends it without the token of a form.
Route::post('/csp-report', CspReport::class)->withoutMiddleware('web')
    ->middleware('throttle:30,1,csp-report')->name('csp.report');

// An unknown address still passes the web middleware, so its error page knows the language and the account.
Route::fallback(fn () => abort(404));
