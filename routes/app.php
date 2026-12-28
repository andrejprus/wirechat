<?php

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

// An unknown address still passes the web middleware, so its error page knows the language and the account.
Route::fallback(fn () => abort(404));
