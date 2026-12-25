<?php

namespace App\Providers;

use App\Broadcasting\TolerantPusherBroadcaster;
use Illuminate\Broadcasting\BroadcastManager;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\ServiceProvider;

class DemoServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    #[\Override]
    public function register(): void
    {
        // The private "local" disk is not served over HTTP.
        config(['filesystems.disks.local.serve' => false]);

        if (config('demo.enabled')) {
            $this->tolerateUnreachableReverb();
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
        // The demo's own tables, kept out of database/migrations, which the package publishes.
        $this->loadMigrationsFrom(database_path('demo-migrations'));

        $this->configureLocalDemo();
    }

    /**
     * Settings of the browser demo (see .env.example), never used in tests.
     */
    protected function configureLocalDemo(): void
    {
        if (! config('demo.enabled')) {
            return;
        }

        // The demo's Vite entry is SCSS.
        config(['wirechat.stylesheet' => 'resources/css/demo.scss']);

        $this->configureLocalDemoBroadcasting();

        // Login, registration and password reset pages of the demo.
        $this->app->register(DemoAuthServiceProvider::class);
    }

    /**
     * Realtime updates of the demo through Laravel Reverb.
     */
    protected function configureLocalDemoBroadcasting(): void
    {
        config(['reverb.apps.apps.0.allowed_origins' => ['wirechat.test']]);

        // The application registers no /broadcasting/auth route otherwise.
        Broadcast::routes(['middleware' => ['web', 'auth']]);
    }
}
