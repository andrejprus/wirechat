<?php

namespace Workbench\App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Workbench\App\Http\Middleware\BlockPasswordlessSignIn;

/**
 * Real sign-in for the browser demo. Registered by WorkbenchServiceProvider
 * only when WIRECHAT_DEMO is set.
 */
class DemoAuthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $workbench = dirname(__DIR__, 2);

        $this->loadTranslationsFrom($workbench.'/lang', 'demo');
        $this->loadJsonTranslationsFrom($workbench.'/lang');
        $this->loadViewsFrom($workbench.'/resources/views', 'demo');

        // Adds "Log out" to the chat settings drawer without changing the package.
        View::getFinder()->prependNamespace('wirechat', $workbench.'/resources/views/overrides');
        View::addNamespace('wirechat-package', dirname($workbench).'/resources/views');

        $kernel = $this->app->make(Kernel::class);
        $kernel->prependMiddleware(BlockPasswordlessSignIn::class);
        // Ends other sessions of a user after a password reset.
        $kernel->appendMiddlewareToGroup('web', AuthenticateSession::class);

        Route::middleware('web')->group($workbench.'/routes/demo-auth.php');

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
                ->subject(__('demo::auth.mail.subject'))
                ->greeting(__('demo::auth.mail.greeting', ['name' => $user->name]))
                ->line(__('demo::auth.mail.intro'))
                ->action(__('demo::auth.mail.action'), call_user_func(ResetPassword::$createUrlCallback, $user, $token))
                ->line(__('demo::auth.mail.expires', ['count' => $minutes]))
                ->line(__('demo::auth.mail.ignore'))
                ->salutation(config('app.name'));
        });
    }
}
