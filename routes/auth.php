<?php

/*
 * Sign-in pages (see AuthServiceProvider).
 */

use App\Http\Controllers\AnnouncementMailController;
use App\Http\Controllers\AnnouncementReadController;
use App\Http\Controllers\Auth\AccountRequestController;
use App\Http\Controllers\Auth\LocaleController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\ProfilePhotoController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\RestrictionController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\Auth\TwoFactorController;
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
    // The time zone that follows from the chosen country, city or both.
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

    // Asking for a copy of one's data, or for the account to be deleted.
    Route::get('/account/requests', [AccountRequestController::class, 'show'])->middleware('verified')->name('account.requests');
    Route::post('/account/requests', [AccountRequestController::class, 'store'])->middleware(['verified', 'throttle:6,1'])->name('account.requests.store');

    Route::get('/email/verify', [VerificationController::class, 'notice'])->name('verification.notice');
    // Signed without the host: the link is built from APP_URL (AuthServiceProvider).
    Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verify'])
        ->middleware(['signed:relative', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [VerificationController::class, 'send'])->name('verification.send');
});

// Why an account is restricted, for the signed-in and the blocked alike.
Route::controller(RestrictionController::class)->group(function (): void {
    Route::get('/restriction', 'show')->name('account.restriction');
    Route::post('/restriction/acknowledge', 'acknowledge')->name('account.restriction.acknowledge');
    Route::post('/restriction/{case}/appeal', 'appeal')->whereNumber('case')->middleware('throttle:6,1')->name('account.restriction.appeal');
    Route::get('/restriction/export', 'export')->middleware('throttle:6,1')->name('account.export');
});

Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

Route::middleware(['signed', 'throttle:30,1'])->controller(AnnouncementMailController::class)->group(function (): void {
    Route::get('/announcements/{announcement}/mail/{user}', 'show')->whereNumber(['announcement', 'user'])->name('announcements.mail');
    Route::post('/announcements/{announcement}/mail/{user}', 'store')->whereNumber(['announcement', 'user'])->name('announcements.mail.read');
});

Route::post('/logout', [SessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function (): void {
    Route::get('/two-factor', [TwoFactorController::class, 'show'])->name('two-factor');
    Route::post('/two-factor', [TwoFactorController::class, 'store'])->name('two-factor.store');
    Route::delete('/two-factor', [TwoFactorController::class, 'destroy'])->name('two-factor.destroy');
    Route::post('/announcements/{announcement}/read', AnnouncementReadController::class)->whereNumber('announcement')->name('announcements.read');
});
