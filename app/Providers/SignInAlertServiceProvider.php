<?php

namespace App\Providers;

use App\Auth\SignInAlerts;
use App\Http\Controllers\Auth\SignInAlertController;
use App\Livewire\Account\SignInAlertCards;
use App\Models\User;
use App\View\Composers\SignInAlertList;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/** The alerts about sign-ins from new devices (see SignInAlerts). */
class SignInAlertServiceProvider extends ServiceProvider
{
    #[\Override]
    public function register(): void
    {
        $this->app->scoped(SignInAlerts::class);
    }

    public function boot(): void
    {
        View::composer('app::sign-in-alerts', SignInAlertList::class);
        Livewire::component('app.sign-in-alerts', SignInAlertCards::class);

        Route::middleware(['web', 'auth', 'verified', 'throttle:30,1,sign-in-alerts'])->controller(SignInAlertController::class)->group(function (): void {
            Route::post('/account/sign-ins/{alert}/confirm', 'confirm')->whereNumber('alert')->name('account.sign-ins.confirm');
            Route::post('/account/sign-ins/{alert}/reject', 'reject')->whereNumber('alert')->name('account.sign-ins.reject');
            Route::post('/account/sign-ins/{alert}/hide', 'hide')->whereNumber('alert')->name('account.sign-ins.hide');
            Route::post('/account/sign-ins/close', 'close')->name('account.sign-ins.close');
        });

        // However the password was changed, the reminder about it has done its work.
        User::updated(function (User $user): void {
            if ($user->wasChanged('password')) {
                $this->app->make(SignInAlerts::class)->closeRejected($user);
            }
        });
    }
}
