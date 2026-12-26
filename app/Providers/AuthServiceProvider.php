<?php

namespace App\Providers;

use App\Http\Middleware\BlockPasswordlessSignIn;
use App\Http\Middleware\SetLocale;
use App\Livewire\Account\ChatAppearance;
use App\Livewire\Account\Profile;
use App\View\Composers\AppearanceLabels;
use App\View\Composers\AuthField;
use App\View\Composers\AuthIcon;
use App\View\Composers\LocaleSelector;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/**
 * Sign-in, registration, email verification and password reset. Registered by AppServiceProvider.
 */
class AuthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $root = dirname(__DIR__, 2);
        $views = $root.'/app/views';

        $this->loadTranslationsFrom($root.'/lang', 'app');
        $this->loadJsonTranslationsFrom($root.'/lang');
        $this->loadViewsFrom($views, 'app');
        View::composer('app::auth.field', AuthField::class);
        View::composer('app::auth.icon', AuthIcon::class);
        View::composer('app::auth.locale', LocaleSelector::class);
        View::composer([
            'app::settings.preferences',
            'app::settings.chat-appearance-link',
            'app::settings.chat-appearance',
        ], AppearanceLabels::class);

        // Account editing and browser preferences belong to this application.
        Livewire::component('app.settings.profile', Profile::class);
        Livewire::component('app.settings.chat-appearance', ChatAppearance::class);
        View::getFinder()->prependNamespace('wirechat', $views.'/overrides');
        View::addNamespace('wirechat-package', $root.'/resources/views');

        $kernel = $this->app->make(Kernel::class);
        $kernel->prependMiddleware(BlockPasswordlessSignIn::class);
        // Ends other sessions of a user after a password reset.
        $kernel->appendMiddlewareToGroup('web', AuthenticateSession::class);
        // Livewire's update requests use this group too.
        $kernel->appendMiddlewareToGroup('web', SetLocale::class);

        Route::middleware('web')->group($root.'/routes/auth.php');

        $this->configureResetMail();
        $this->configureVerificationMail();
    }

    protected function configureVerificationMail(): void
    {
        $minutes = fn (): int => (int) config('auth.verification.expire', 60);

        // Built from APP_URL, as the reset link below.
        VerifyEmail::createUrlUsing(fn ($user) => rtrim(config('app.url'), '/').URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes($minutes()),
            ['id' => $user->getKey(), 'hash' => sha1($user->getEmailForVerification())],
            absolute: false,
        ));

        VerifyEmail::toMailUsing(fn ($user, string $url) => (new MailMessage)
            ->subject(__('app::auth.verify.mail.subject'))
            ->greeting(__('app::auth.mail.greeting', ['name' => $user->name]))
            ->line(__('app::auth.verify.mail.intro'))
            ->action(__('app::auth.verify.mail.action'), $url)
            ->line(__('app::auth.verify.mail.expires', ['count' => $minutes()]))
            ->line(__('app::auth.verify.mail.ignore'))
            ->salutation(config('app.name')));
    }

    protected function configureResetMail(): void
    {
        // Built from APP_URL, so a forged Host header cannot redirect the link.
        ResetPassword::createUrlUsing(fn ($user, string $token) => rtrim(config('app.url'), '/').route('password.reset', [
            'token' => $token,
            'email' => $user->getEmailForPasswordReset(),
        ], false));

        ResetPassword::toMailUsing(function ($user, string $token) {
            $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

            return (new MailMessage)
                ->subject(__('app::auth.mail.subject'))
                ->greeting(__('app::auth.mail.greeting', ['name' => $user->name]))
                ->line(__('app::auth.mail.intro'))
                ->action(__('app::auth.mail.action'), call_user_func(ResetPassword::$createUrlCallback, $user, $token))
                ->line(__('app::auth.mail.expires', ['count' => $minutes]))
                ->line(__('app::auth.mail.ignore'))
                ->salutation(config('app.name'));
        });
    }
}
