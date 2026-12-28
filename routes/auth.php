<?php

/*
 * Sign-in pages (see AuthServiceProvider).
 */

use App\Http\Controllers\Auth\BlockedController;
use App\Http\Controllers\Auth\LocaleController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\ProfilePhotoController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\Auth\VerificationController;
use App\Services\Account\ProfileOptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store']);

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);

    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    // The choices of the profile form, fetched when a list is first opened.
    Route::get('/account/options/{list}', fn (Request $request, string $list) => response()->json(
        ProfileOptions::list($list, is_string($country = $request->query('country')) ? $country : ''),
    ))->whereIn('list', ProfileOptions::LISTS)->name('account.options');
    // The time zone that follows from the chosen country and city.
    Route::get('/account/time-zone', function (Request $request) {
        ['country' => $country, 'city' => $city] = array_map(
            fn (mixed $value): string => is_string($value) ? $value : '',
            ['country' => $request->query('country'), 'city' => $request->query('city')],
        );
        $zone = ProfileOptions::zoneFor($country, $city);

        return response()->json(['value' => $zone, 'label' => ProfileOptions::label('timezone', $zone)]);
    })->name('account.zone');
    Route::get('/profile-photos/{owner}/{version}.jpg', ProfilePhotoController::class)
        ->whereNumber('owner')->where('version', '[a-f0-9]{40}')
        ->middleware('verified')
        ->name('profile.photo');

    Route::get('/email/verify', [VerificationController::class, 'notice'])->name('verification.notice');
    // Signed without the host: the link is built from APP_URL (AuthServiceProvider).
    Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verify'])
        ->middleware(['signed:relative', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [VerificationController::class, 'send'])->name('verification.send');
});

// Why a restricted account cannot sign in.
Route::get('/blocked', BlockedController::class)->name('account.blocked');

Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

Route::post('/logout', [SessionController::class, 'destroy'])->middleware('auth')->name('logout');
