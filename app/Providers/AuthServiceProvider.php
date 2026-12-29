<?php

namespace App\Providers;

use App\Admin\SessionRegistry;
use App\Auth\DeviceUserProvider;
use App\Auth\PasswordChange;
use App\Auth\SignInLocks;
use App\Auth\TrustedDevices;
use App\Http\Middleware\BlockPasswordlessSignIn;
use App\Http\Middleware\DemoCapacity;
use App\Http\Middleware\EnforceSiteSettings;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\SignOutBlockedUsers;
use App\Http\Middleware\TrackSession;
use App\Http\Middleware\TrustDevice;
use App\Livewire\Account\AccountDeletion;
use App\Livewire\Account\ChatAppearance;
use App\Livewire\Account\Devices;
use App\Livewire\Account\DiscoverySwitches;
use App\Livewire\Account\Language;
use App\Livewire\Account\Menu;
use App\Livewire\Account\Profile;
use App\Models\User;
use App\Moderation\AccountRequest;
use App\Services\Account\ProfileDetails;
use App\View\Composers\AppearanceLabels;
use App\View\Composers\AuthField;
use App\View\Composers\AuthIcon;
use App\View\Composers\AuthIdentity;
use App\View\Composers\AuthMail;
use App\View\Composers\AuthProfileEntry;
use App\View\Composers\Brand;
use App\View\Composers\DeployedVersion;
use App\View\Composers\LocaleSelector;
use App\View\Composers\LockNotice;
use App\View\Composers\SignInOptions;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Wirechat\Wirechat\Enums\PrivacySetting;
use Wirechat\Wirechat\Services\Privacy;
use Wirechat\Wirechat\Services\SecretChats;

/**
 * Sign-in, registration, email verification and password reset. Registered by AppServiceProvider.
 */
class AuthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // A wrong password and an unknown address take the same time to refuse. Set before a guard is made.
        config(['auth.timebox_duration' => 600000]);

        $root = dirname(__DIR__, 2);
        $views = $root.'/app/views';

        $this->loadTranslationsFrom($root.'/lang', 'app');
        $this->loadTranslationsFrom($root.'/app/lang', 'account');
        $this->loadJsonTranslationsFrom($root.'/lang');
        $this->loadViewsFrom($views, 'app');
        // Registered beside the views they fill, so those render wherever this provider is loaded.
        View::composer(['app::auth.layout', 'app::layouts.app-shell', 'app::banner'], Brand::class);
        View::composer(['app::auth.login', 'app::auth.register'], SignInOptions::class);
        View::composer('app::auth.layout', LockNotice::class);
        View::composer('app::auth.field', AuthField::class);
        View::composer('app::auth.icon', AuthIcon::class);
        View::composer(['app::auth.locale', 'app::settings.language', 'app::settings.preferences'], LocaleSelector::class);
        // The signed-in account in the top corner of the chat screens.
        View::composer('app::account-menu', AuthIdentity::class);
        View::composer('wirechat::livewire.chats.settings.index', AuthProfileEntry::class);
        // The search result and its destination share the same availability check.
        View::composer([
            'wirechat::livewire.chats.settings.index',
            'wirechat::livewire.chats.settings.security-privacy',
        ], static function ($view): void {
            $user = Auth::guard('web')->user();
            if ($user instanceof User && $user === auth()->user() && $user->hasVerifiedEmail() && AccountRequest::available()) {
                $view->with('securityFooterComponent', 'app.settings.account-deletion');
            }
        });
        // Info::authorizeDialog has already checked private membership. Keep the
        // extended biography out of lists, search results and model payloads.
        View::composer('wirechat::livewire.chat.info', static function ($view): void {
            $receiver = $view->getData()['receiver'] ?? null;
            if ($receiver instanceof User && auth()->user() instanceof User && ProfileDetails::available()) {
                $profile = $receiver->profile()->first();
                if ($profile) {
                    // Whoever may not see the profile still gets the username, to know who this is.
                    $shown = app(Privacy::class)->showsProfile($receiver);
                    // The marital status needs both: the profile and its own audience.
                    $marital = $shown && app(Privacy::class)->allows($receiver, auth()->user(), PrivacySetting::MARITAL_STATUS);
                    $view->with('receiver', (clone $receiver)->setAttribute('wirechat_subtitle', $shown ? $profile->introduction() : null)
                        ->setAttribute('wirechat_tags', $shown ? $profile->interests ?? [] : [])
                        ->setAttribute('wirechat_tags_heading', __('account::profile.interests'))
                        ->setAttribute('wirechat_details', $shown ? $profile->details($marital) : $profile->identity()));
                }
            }
        });
        View::composer('app::mail.account', AuthMail::class);
        // Under the sign-in pages, Settings and the administration.
        View::composer('app::deployed-version', DeployedVersion::class);
        View::composer([
            'app::settings.preferences',
            'app::settings.chat-appearance',
        ], AppearanceLabels::class);

        // Account editing and browser preferences belong to this application.
        Livewire::component('app.settings.profile', Profile::class);
        Livewire::component('app.settings.account-deletion', AccountDeletion::class);
        Livewire::component('app.discovery-switches', DiscoverySwitches::class);
        Livewire::component('app.settings.chat-appearance', ChatAppearance::class);
        Livewire::component('app.settings.language', Language::class);
        Livewire::component('app.settings.devices', Devices::class);
        Livewire::component('app.account-menu', Menu::class);
        View::getFinder()->prependNamespace('wirechat', $views.'/overrides');
        View::addNamespace('wirechat-package', $root.'/resources/views');

        $kernel = $this->app->make(Kernel::class);
        $kernel->prependMiddleware(BlockPasswordlessSignIn::class);
        // Ends other sessions of a user after a password reset.
        $kernel->appendMiddlewareToGroup('web', AuthenticateSession::class);
        $kernel->appendMiddlewareToGroup('web', SignOutBlockedUsers::class);
        // Each session belongs to a device that can be ended by itself.
        $kernel->appendMiddlewareToGroup('web', TrustDevice::class);
        // The account's own list of sessions, for the administration.
        $kernel->appendMiddlewareToGroup('web', TrackSession::class);
        // Maintenance mode and the sign-in settings, after the account is known.
        $kernel->appendMiddlewareToGroup('web', EnforceSiteSettings::class);
        // Livewire's update requests use this group too.
        $kernel->appendMiddlewareToGroup('web', SetLocale::class);
        EncryptCookies::except(SetLocale::APP_COOKIE);
        // Ahead of the CSRF check, so that the page of an expired form speaks the visitor's language.
        $kernel->addToMiddlewarePriorityAfter(StartSession::class, SetLocale::class);
        if ($this->app->environment(['local', 'testing'])) {
            $kernel->appendMiddlewareToGroup('web', DemoCapacity::class);
        }

        Route::middleware('web')->group($root.'/routes/auth.php');

        $this->configureDevices();
        // A reset, a change in the settings or by an administrator.
        User::updated(function (User $user): void {
            if ($user->wasChanged('password')) {
                $this->app->make(SignInLocks::class)->forget($user);
            }
        });

        $this->configureResetMail();
        $this->configureVerificationMail();
    }

    /** A remember credential per device (see TrustedDevices). */
    protected function configureDevices(): void
    {
        // Asked once per request, so a long-running process keeps no answer of an older one.
        $this->app->scoped(TrustedDevices::class);
        // A secret chat key belongs to a trusted device and ends with it.
        SecretChats::trustDevicesUsing(
            static fn ($user): ?int => $user instanceof User && app(TrustedDevices::class)->available()
                ? app(TrustedDevices::class)->current(request(), $user) : null,
            static fn ($user, int $id): bool => ! $user instanceof User || ! app(TrustedDevices::class)->available()
                || app(TrustedDevices::class)->exists($user, $id),
        );
        Auth::provider('eloquent', fn ($app, array $config) => new DeviceUserProvider($app['hash'], $config['model']));
        // A guard made before this provider booted would keep the framework's own.
        Auth::forgetGuards();

        Event::listen(Login::class, function (Login $event): void {
            $devices = $this->app->make(TrustedDevices::class);
            $request = $this->app->make('request');

            if ($event->guard === 'web' && $event->user instanceof User && $request->hasSession() && $devices->available()) {
                $devices->signedIn($request, $event->user, $event->remember, Auth::guard('web')->viaRemember());
            }
        });
        // A sign-in by remember cookie shows nobody at work, so the idle setting takes it as long
        // idle. Noted here, as the request that made it may be refused before that setting is read.
        Event::listen(Login::class, function (Login $event): void {
            $request = $this->app->make('request');

            if ($event->guard === 'web' && $request->hasSession() && Auth::guard('web')->viaRemember()) {
                $request->session()->put('seen_at', 1);
            }
        });
        Event::listen(Logout::class, function (Logout $event): void {
            $devices = $this->app->make(TrustedDevices::class);
            $request = $this->app->make('request');

            if ($event->guard === 'web' && $event->user instanceof User && $request->hasSession() && $devices->available()) {
                $devices->signedOut($request, $event->user);
            }
        });
        // Whoever reset the password may not be who is signed in elsewhere.
        Event::listen(PasswordReset::class, function (PasswordReset $event): void {
            if (! $event->user instanceof User) {
                return;
            }

            if ($this->app->make(TrustedDevices::class)->available()) {
                $this->app->make(SessionRegistry::class)->end($event->user);
            }

            PasswordChange::done($event->user);
        });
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

        VerifyEmail::toMailUsing(fn ($user, string $url) => $this->accountMail(
            $user->hasVerifiedEmail() ? $user->name : null, $url, $minutes(), verification: true,
        ));
    }

    protected function configureResetMail(): void
    {
        // Built from APP_URL, so a forged Host header cannot redirect the link.
        ResetPassword::createUrlUsing(fn ($user, #[\SensitiveParameter] string $token) => rtrim(config('app.url'), '/').route('password.reset', [
            'token' => $token,
            'email' => $user->getEmailForPasswordReset(),
        ], false));

        ResetPassword::toMailUsing(fn ($user, #[\SensitiveParameter] string $token) => $this->accountMail(
            $user->hasVerifiedEmail() ? $user->name : null,
            call_user_func(ResetPassword::$createUrlCallback, $user, $token),
            (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire'),
            verification: false,
        ));
    }

    /** Until an address is proven, whoever typed the name may not be who reads the letter: no name then. */
    private function accountMail(?string $name, string $url, int $minutes, bool $verification): MailMessage
    {
        $copy = $verification ? 'app::auth.verify.mail' : 'app::auth.mail';

        return (new MailMessage)
            ->subject(__("$copy.subject"))
            ->greeting($name === null ? __('app::auth.mail.greeting_unnamed') : __('app::auth.mail.greeting', ['name' => $name]))
            ->line(__("$copy.intro"))
            ->action(__("$copy.action"), $url)
            ->line(__("$copy.expires", ['count' => $minutes]))
            ->line(__("$copy.ignore"))
            ->salutation(config('app.name'))
            ->theme('app::mail.theme')
            ->markdown('app::mail.account', ['verification' => $verification]);
    }
}
