<?php

namespace Wirechat\Wirechat\Tests\Application;

use App\Providers\AppServiceProvider;
use App\Providers\Wirechat\AdminPanelProvider;
use App\Providers\Wirechat\ChatPanelProvider;
use Christophrumpel\MissingLivewireAssertions\MissingLivewireAssertionsServiceProvider;
use Livewire\LivewireServiceProvider;
use Wirechat\Wirechat\Tests\TestCase;
use Wirechat\Wirechat\WirechatServiceProvider;

/**
 * The providers of the application (bootstrap/providers.php) on Testbench, with
 * its panels instead of the panel of the package tests.
 */
abstract class ApplicationTestCase extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            LivewireServiceProvider::class,
            WirechatServiceProvider::class,
            MissingLivewireAssertionsServiceProvider::class,
            AppServiceProvider::class,
            AdminPanelProvider::class,
            ChatPanelProvider::class,
        ];
    }

    protected function defineEnvironment($app)
    {
        parent::defineEnvironment($app);

        $app['config']->set('admin', require __DIR__.'/../../config/admin.php');
        $app['config']->set('admin.emails', ['boss@example.test']);
        $app['config']->set('app.url', 'http://localhost');
        $app['config']->set('broadcasting.default', 'null');
    }

    /** The application brings its own home and login pages. */
    protected function defineWebRoutes($router) {}
}
