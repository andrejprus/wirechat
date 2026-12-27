<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| The application's own routes. The chat routes of the panels come from the
| package (routes/web.php), the sign-in pages from routes/auth.php.
|
*/

Route::redirect('/', '/test');

// An unknown address still passes the web middleware, so its error page knows the language and the account.
Route::fallback(fn () => abort(404));
