<?php

namespace Workbench\App\Providers;

use Illuminate\Broadcasting\BroadcastManager;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Livewire\LivewireServiceProvider;
use Wirechat\Wirechat\Livewire\Chat\Chats;
use Wirechat\Wirechat\WirechatServiceProvider;
use Workbench\App\Broadcasting\TolerantPusherBroadcaster;

class WorkbenchServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    #[\Override]
    public function register(): void
    {
        if (env('WIRECHAT_DEMO')) {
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
        //
        //  \Livewire\Livewire::forceAssetInjection();

        //  Livewire::component('chat-list', Chats::class);

        // $this->app->register(WirechatServiceProvider::class);
        // $this->app->register(LivewireServiceProvider::class);

        // Register the WirechatServiceProvider

        $this->configureLocalDemo();
    }

    /**
     * Paths for the browser demo (see workbench/demo-env.php), never used in tests.
     */
    protected function configureLocalDemo(): void
    {
        if (! env('WIRECHAT_DEMO')) {
            return;
        }

        $root = dirname(__DIR__, 3);

        // The web root of the local site, holding the Vite build and uploads.
        $this->app->usePublicPath($root.'/public');

        // The demo's Vite entry is SCSS.
        config(['wirechat.stylesheet' => 'resources/css/app.scss']);

        // Keep uploads out of vendor/.
        config(['filesystems.disks.public.root' => $root.'/workbench/storage/app/public']);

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

        // The Testbench skeleton has no /broadcasting/auth route of its own.
        Broadcast::routes(['middleware' => ['web', 'auth']]);
    }
}
