<?php

namespace App\Providers;

use App\Broadcasting\TolerantPusherBroadcaster;
use App\Models\User;
use App\Services\Account\DemoHistory;
use Illuminate\Auth\Events\Login;
use Illuminate\Broadcasting\BroadcastManager;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Pusher\Pusher;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Whether events reach a broadcaster; "null" and "log" deliver nothing.
     */
    public static function hasBroadcaster(): bool
    {
        return ! in_array(config('broadcasting.default'), [null, 'null', 'log'], true);
    }

    /**
     * Register services.
     */
    #[\Override]
    public function register(): void
    {
        // The private "local" disk is not served over HTTP.
        config(['filesystems.disks.local.serve' => false]);

        $this->disableRealtimeWithoutPusher();

        // With a queue worker a failed publish has to fail its job, so it is retried.
        if (config('broadcasting.default') === 'reverb' && config('queue.default') === 'sync') {
            $this->tolerateUnreachableReverb();
        }
    }

    /**
     * The Reverb and Pusher drivers need the Pusher library, which arrives with
     * laravel/reverb, a development dependency of this repository. After
     * `composer install --no-dev` the application runs without realtime updates.
     */
    protected function disableRealtimeWithoutPusher(): void
    {
        $driver = config('broadcasting.connections.'.config('broadcasting.default').'.driver');

        if (in_array($driver, ['reverb', 'pusher'], true) && ! class_exists(Pusher::class)) {
            config(['broadcasting.default' => 'null']);
        }
    }

    /**
     * Registered early: the package resolves the broadcaster while booting, to
     * attach its channels, so the replacement has to be in place before that.
     */
    protected function tolerateUnreachableReverb(): void
    {
        // Do not hold up a request for long when Reverb is down.
        config(['broadcasting.connections.reverb.client_options' => ['connect_timeout' => 1, 'timeout' => 3]]);

        $this->callAfterResolving(BroadcastManager::class, function (BroadcastManager $manager) {
            $manager->extend('reverb', fn ($app, array $config) => new TolerantPusherBroadcaster(
                $app->make(BroadcastManager::class)->pusher($config)
            ));
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // The application's own tables, kept out of database/migrations, which the package publishes.
        $this->loadMigrationsFrom(database_path('app-migrations'));

        // The application's Vite entry is SCSS.
        config(['wirechat.stylesheet' => 'resources/css/application.scss']);

        // Livewire retains the chat assets across navigation and component updates.
        // Opening the profile editor also imports a module the page already loaded.
        Vite::usePreloadTagAttributes(static function (string $src, string $url, ?array $chunk, array $manifest): array|false {
            $entry = 'resources/js/app.js';
            $shared = ['resources/css/application.scss', $entry, ...($manifest[$entry]['imports'] ?? [])];

            if (! in_array($src, $shared, true)) {
                return [];
            }

            if (request()->header('X-Livewire-Navigate') === '1' || request()->hasHeader('X-Livewire')) {
                return false;
            }

            return ['data-chat-preload' => true];
        });

        if (static::hasBroadcaster()) {
            $this->configureBroadcasting();
        }

        // Login, registration and password reset pages.
        $this->app->register(AuthServiceProvider::class);

        if ($this->app->environment(['local', 'testing'])) {
            User::saved(static function (User $user): void {
                if ($user->wasRecentlyCreated || $user->wasChanged('email_verified_at')) {
                    app(DemoHistory::class)->welcome($user);
                }
            });
            Event::listen(Login::class, static function (Login $event): void {
                if ($event->user instanceof User) {
                    app(DemoHistory::class)->welcome($event->user);
                }
            });
        }
    }

    /**
     * Realtime updates.
     */
    protected function configureBroadcasting(): void
    {
        // Reverb accepts browsers on the application's own host only.
        if (is_string($host = parse_url((string) config('app.url'), PHP_URL_HOST))) {
            config(['reverb.apps.apps.0.allowed_origins' => [$host]]);
        }

        // The application registers no /broadcasting/auth route otherwise.
        Broadcast::routes(['middleware' => ['web', 'auth']]);
    }
}
