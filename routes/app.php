<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
| The chat routes of the panels come from the package (routes/web.php).
|
*/

// Needed for testing purposes
Route::get('/', function () {
    if (config('demo.enabled')) {
        return redirect('/test');
    }

    return 'welcome';
});

// Needed for testing purposes. The local demo has real pages (demo-auth.php).
if (! config('demo.enabled')) {
    Route::middleware('guest')->get('/login', fn () => 'login page')->name('login');
}
