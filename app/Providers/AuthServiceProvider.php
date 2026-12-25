<?php

namespace App\Providers;

use App\Http\Middleware\BlockPasswordlessSignIn;
use App\View\Composers\AuthField;
use App\View\Composers\AuthIcon;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

/**
 * Sign-in, registration and password reset. Registered by AppServiceProvider.
 */
class AuthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $root = dirname(__DIR__, 2);
        $resources = $root.'/resources/app';

        $this->loadTranslationsFrom($resources.'/lang', 'app');
        $this->loadJsonTranslationsFrom($resources.'/lang');
        $this->loadViewsFrom($resources.'/views', 'app');
        View::composer('app::auth.field', AuthField::class);
        View::composer('app::auth.icon', AuthIcon::class);

        // Adds "Log out" to the chat settings drawer without changing the package.
        View::getFinder()->prependNamespace('wirechat', $resources.'/views/overrides');
        View::addNamespace('wirechat-package', $root.'/resources/views');

        $kernel = $this->app->make(Kernel::class);
        $kernel->prependMiddleware(BlockPasswordlessSignIn::class);
        // Ends other sessions of a user after a password reset.
        $kernel->appendMiddlewareToGroup('web', AuthenticateSession::class);

        Route::middleware('web')->group($root.'/routes/auth.php');

        $this->configureResetMail();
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
